import 'dart:async';
import 'dart:io';
import 'dart:math';

import 'package:childstory/data/local_story_data_source.dart';
import 'package:childstory/data/story_api_client.dart';
import 'package:childstory/data/story_download_manager.dart';
import 'package:childstory/model/story.dart';
import 'package:childstory/presentation/story_list_page.dart';
import 'package:childstory/repository/story_repository.dart';
import 'package:childstory/state/story_list_controller.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('API client sends paging filters and reads count', () async {
    final server = _FakeStoryServer();
    final client = _apiClient(server.dio);

    final page = await client.getStories(
      page: 2,
      perPage: 10,
      search: 'pelangi',
      sort: 'title_asc',
    );
    final total = await client.getStoryCount();

    expect(page.currentPage, 2);
    expect(page.lastPage, 3);
    expect(page.total, 27);
    expect(page.stories.length, 10);
    expect(total, 27);
    final request = server.requests.firstWhere(
      (request) => request.path == '/stories',
    );
    expect(request.queryParameters, {
      'page': 2,
      'per_page': 10,
      'sort': 'title_asc',
      'search': 'pelangi',
    });
  });

  test('downloaded story appears before network then pages reach 27', () async {
    final root = await Directory.systemTemp.createTemp('story_list_local_');
    addTearDown(() => root.delete(recursive: true));
    final local = await _localWithStory(root, 1);
    final firstPageGate = Completer<void>();
    final server = _FakeStoryServer(firstPageGate: firstPageGate);
    final controller = _controller(local, server.dio);
    addTearDown(controller.dispose);

    final load = controller.load();
    await _waitUntil(() => controller.stories.isNotEmpty);

    expect(controller.stories, hasLength(1));
    expect(controller.stories.single.isOffline, isTrue);
    expect(controller.status, StoryListStatus.ready);

    firstPageGate.complete();
    await load;
    expect(controller.totalStories, 27);
    expect(controller.stories, hasLength(10));
    expect(
      controller.stories.firstWhere((story) => story.id == 1).isOffline,
      isTrue,
    );

    await controller.loadMore();
    await controller.loadMore();

    expect(controller.stories, hasLength(27));
    expect(controller.stories.map((story) => story.id).toSet(), hasLength(27));
    expect(controller.hasMore, isFalse);

    await controller.updateQuery(sort: StorySort.offline);
    expect(controller.stories.first.id, 1);
    expect(controller.stories.first.isOffline, isTrue);
    final sortRequest = server.requests.lastWhere(
      (request) => request.path == '/stories',
    );
    expect(sortRequest.queryParameters['sort'], 'newest');
    expect(sortRequest.queryParameters['page'], 1);
  });

  test(
    'offline mode uses valid downloaded total and stops load more',
    () async {
      final root = await Directory.systemTemp.createTemp('story_list_offline_');
      addTearDown(() => root.delete(recursive: true));
      final local = await _localWithStory(root, 3);
      final server = _FakeStoryServer(offline: true);
      final controller = _controller(local, server.dio);
      addTearDown(controller.dispose);

      await controller.load();

      expect(controller.status, StoryListStatus.ready);
      expect(controller.usingOfflineData, isTrue);
      expect(controller.totalStories, 1);
      expect(controller.offlineStories, 1);
      expect(controller.hasMore, isFalse);
      expect(controller.stories.single.id, 3);

      await controller.delete(controller.stories.single);
      expect(controller.totalStories, 0);
      expect(controller.offlineStories, 0);
      expect(controller.stories, isEmpty);
    },
  );

  test('load more failure keeps existing stories and can be retried', () async {
    final root = await Directory.systemTemp.createTemp('story_list_retry_');
    addTearDown(() => root.delete(recursive: true));
    final local = LocalStoryDataSource(documentsDirectory: () async => root);
    final server = _FakeStoryServer(failPageOnce: 2);
    final controller = _controller(local, server.dio);
    addTearDown(controller.dispose);

    await controller.load();
    await controller.loadMore();

    expect(controller.stories, hasLength(10));
    expect(controller.loadMoreError, isNotNull);
    expect(controller.hasMore, isTrue);

    await controller.retryLoadMore();
    expect(controller.stories, hasLength(20));
    expect(controller.loadMoreError, isNull);
  });

  testWidgets(
    'scrollable list renders all batches without pagination controls',
    (tester) async {
      late Directory root;
      late StoryListController controller;
      await tester.runAsync(() async {
        root = await Directory.systemTemp.createTemp('story_list_scroll_');
        final local = LocalStoryDataSource(
          documentsDirectory: () async => root,
        );
        final server = _FakeStoryServer();
        controller = _controller(local, server.dio);
        await controller.load();
        await controller.loadMore();
        await controller.loadMore();
      });
      addTearDown(() => root.delete(recursive: true));
      addTearDown(controller.dispose);

      await tester.pumpWidget(
        MaterialApp(home: StoryListPage(controller: controller)),
      );

      expect(controller.stories, hasLength(27));
      expect(find.byType(CustomScrollView), findsOneWidget);
      expect(find.textContaining('Halaman'), findsNothing);
      await tester.pumpWidget(const SizedBox.shrink());
    },
  );
}

StoryApiClient _apiClient(Dio dio) => StoryApiClient(
  baseUrl: 'https://api.test',
  mediaBaseUrl: 'https://media.test',
  dio: dio,
);

StoryListController _controller(LocalStoryDataSource local, Dio dio) =>
    StoryListController(
      repository: StoryRepository(api: _apiClient(dio), local: local),
      downloads: StoryDownloadManager(local: local, dio: dio),
    );

Future<LocalStoryDataSource> _localWithStory(Directory root, int id) async {
  final file = File('${root.path}${Platform.pathSeparator}page-$id.jpg');
  await file.writeAsBytes([1, 2, 3]);
  final local = LocalStoryDataSource(documentsDirectory: () async => root);
  final story = Story.fromJson(_storyJson(id)).copyWith(
    images: [StoryImage(id: id * 100, url: '', order: 1, localPath: file.path)],
    isOffline: true,
  );
  await local.save(story);
  return local;
}

Future<void> _waitUntil(bool Function() condition) async {
  for (var attempt = 0; attempt < 100; attempt++) {
    if (condition()) return;
    await Future<void>.delayed(const Duration(milliseconds: 5));
  }
  fail('Condition was not reached in time.');
}

Map<String, dynamic> _storyJson(int id) {
  final timestamp = DateTime.utc(
    2026,
    1,
    1,
  ).add(Duration(days: id)).toIso8601String();
  return {
    'id': id,
    'slug': 'story-$id',
    'title': 'Story ${id.toString().padLeft(2, '0')}',
    'cover_url': '',
    'version': '1',
    'created_at': timestamp,
    'published_at': timestamp,
    'updated_at': timestamp,
    'images': [
      {'id': id * 100, 'url': '', 'position': 1},
    ],
  };
}

class _FakeStoryServer {
  _FakeStoryServer({
    this.offline = false,
    this.firstPageGate,
    this.failPageOnce,
  }) {
    dio = Dio(BaseOptions(baseUrl: 'https://api.test'));
    dio.interceptors.add(InterceptorsWrapper(onRequest: _handleRequest));
  }

  final bool offline;
  final Completer<void>? firstPageGate;
  final int? failPageOnce;
  final requests = <RequestOptions>[];
  final _failedPages = <int>{};
  late final Dio dio;

  Future<void> _handleRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    requests.add(options);
    if (offline) {
      handler.reject(
        DioException(
          requestOptions: options,
          type: DioExceptionType.connectionError,
          error: 'offline',
        ),
      );
      return;
    }

    if (options.path == '/stories/count') {
      handler.resolve(
        Response(
          requestOptions: options,
          statusCode: 200,
          data: {
            'data': {'total': 27},
          },
        ),
      );
      return;
    }

    if (options.path == '/stories') {
      final page = int.tryParse('${options.queryParameters['page']}') ?? 1;
      if (page == failPageOnce && _failedPages.add(page)) {
        handler.reject(
          DioException(
            requestOptions: options,
            type: DioExceptionType.connectionError,
            error: 'temporary failure',
          ),
        );
        return;
      }
      if (page == 1 && firstPageGate != null) {
        await firstPageGate!.future;
      }
      final start = (page - 1) * 10 + 1;
      final end = min(page * 10, 27);
      handler.resolve(
        Response(
          requestOptions: options,
          statusCode: 200,
          data: {
            'data': [for (var id = start; id <= end; id++) _storyJson(id)],
            'meta': {
              'current_page': page,
              'last_page': 3,
              'per_page': 10,
              'total': 27,
            },
          },
        ),
      );
      return;
    }

    handler.reject(
      DioException(
        requestOptions: options,
        response: Response(requestOptions: options, statusCode: 404),
        type: DioExceptionType.badResponse,
      ),
    );
  }
}
