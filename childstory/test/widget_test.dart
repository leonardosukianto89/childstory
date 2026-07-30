import 'dart:io';

import 'package:childstory/data/local_story_data_source.dart';
import 'package:childstory/model/story.dart';
import 'package:childstory/presentation/story_reader_page.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

Story story({List<StoryImage>? images}) => Story(
  id: 1,
  slug: 'kancil',
  title: 'Kancil',
  coverUrl: '',
  version: '2',
  createdAt: DateTime.utc(2026),
  publishedAt: DateTime.utc(2026),
  updatedAt: DateTime.utc(2026),
  images:
      images ??
      const [
        StoryImage(id: 1, url: 'https://example.test/1.jpg', order: 1),
        StoryImage(id: 2, url: 'https://example.test/2.jpg', order: 2),
      ],
);

void main() {
  test('Laravel story JSON is parsed and images are ordered', () {
    final parsed = Story.fromJson({
      'id': 9,
      'judul': 'Pelangi',
      'slug': 'pelangi',
      'cover': 'cover.jpg',
      'version': 3,
      'updated_at': '2026-01-01T00:00:00Z',
      'images': [
        {'id': 2, 'image_url': 'b.jpg', 'position': 2},
        {'id': 1, 'image_url': 'a.jpg', 'position': 1},
      ],
    });
    expect(parsed.slug, 'pelangi');
    expect(parsed.title, 'Pelangi');
    expect(parsed.images.map((image) => image.id), [1, 2]);
  });

  testWidgets('reader navigates and Next stops at final image', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: StoryReaderPage(
          story: story(),
          imageBuilder: (_) => const ColoredBox(color: Colors.orange),
        ),
      ),
    );
    expect(find.text('1 / 2'), findsOneWidget);
    expect(
      tester.widget<FilledButton>(find.byKey(const Key('previous'))).onPressed,
      isNull,
    );

    await tester.tap(find.byKey(const Key('next')));
    await tester.pumpAndSettle();

    expect(find.text('2 / 2'), findsOneWidget);
    expect(find.text('Selesai'), findsOneWidget);
    expect(
      tester.widget<FilledButton>(find.byKey(const Key('next'))).onPressed,
      isNull,
    );
  });

  testWidgets('reader handles a story with no images', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: StoryReaderPage(story: story(images: [])),
      ),
    );
    expect(find.text('Cerita belum memiliki gambar.'), findsOneWidget);
  });

  test('local metadata reads a valid offline story', () async {
    final root = await Directory.systemTemp.createTemp('childstory_test_');
    addTearDown(() => root.delete(recursive: true));
    final image = File('${root.path}${Platform.pathSeparator}page.jpg');
    await image.writeAsBytes([1, 2, 3]);
    final local = LocalStoryDataSource(documentsDirectory: () async => root);
    final offline = story(
      images: [
        StoryImage(id: 1, url: 'remote.jpg', order: 1, localPath: image.path),
      ],
    ).copyWith(isOffline: true);
    await local.save(offline);

    final loaded = await local.read(offline.id);
    expect(loaded?.isOffline, isTrue);
    expect(await local.filesAreValid(loaded!), isTrue);
  });
}
