import 'package:flutter/foundation.dart';

import '../data/story_download_manager.dart';
import '../model/story.dart';
import '../model/story_page.dart';
import '../repository/story_repository.dart';

enum StoryListStatus { loading, ready, error }

enum StorySort { newest, oldest, titleAsc, titleDesc, offline }

extension StorySortApiValue on StorySort {
  String get apiValue => switch (this) {
    StorySort.newest || StorySort.offline => 'newest',
    StorySort.oldest => 'oldest',
    StorySort.titleAsc => 'title_asc',
    StorySort.titleDesc => 'title_desc',
  };
}

class StoryListController extends ChangeNotifier {
  StoryListController({
    required StoryRepository repository,
    required StoryDownloadManager downloads,
  }) : _repository = repository,
       _downloads = downloads;

  static const pageSize = 10;

  final StoryRepository _repository;
  final StoryDownloadManager _downloads;
  final Map<int, Story> _downloadedStories = {};
  final Map<int, Story> _remoteStories = {};

  StoryListStatus status = StoryListStatus.loading;
  List<Story> stories = [];
  Object? error;
  int totalStories = 0;
  bool hasMore = false;
  bool isLoadingMore = false;
  bool usingOfflineData = false;
  String? loadMoreError;
  String search = '';
  StorySort sort = StorySort.newest;
  final Map<int, double> progress = {};
  final Map<int, String> downloadErrors = {};

  int _currentPage = 0;
  int _generation = 0;

  int get offlineStories => _downloadedStories.length;

  Future<void> load() async {
    final generation = ++_generation;
    status = StoryListStatus.loading;
    error = null;
    loadMoreError = null;
    isLoadingMore = false;
    usingOfflineData = false;
    hasMore = false;
    _currentPage = 0;
    _remoteStories.clear();
    notifyListeners();

    try {
      final downloaded = await _repository.getDownloadedStories();
      if (generation != _generation) return;
      _downloadedStories
        ..clear()
        ..addEntries(downloaded.map((story) => MapEntry(story.id, story)));
    } catch (_) {
      if (generation != _generation) return;
      _downloadedStories.clear();
    }

    totalStories = _downloadedStories.length;
    _rebuildStories();
    if (stories.isNotEmpty) status = StoryListStatus.ready;
    notifyListeners();

    final totalFuture = _loadTotal(generation);
    await _loadFirstPage(generation);
    await totalFuture;
  }

  Future<void> updateQuery({String? search, StorySort? sort}) async {
    final nextSearch = search?.trim() ?? this.search;
    final nextSort = sort ?? this.sort;
    if (nextSearch == this.search && nextSort == this.sort) return;

    this.search = nextSearch;
    this.sort = nextSort;
    final generation = ++_generation;
    error = null;
    loadMoreError = null;
    isLoadingMore = false;
    usingOfflineData = false;
    hasMore = false;
    _currentPage = 0;
    _remoteStories.clear();
    _rebuildStories();
    status = stories.isEmpty ? StoryListStatus.loading : StoryListStatus.ready;
    notifyListeners();

    await _loadFirstPage(generation);
  }

  Future<void> loadMore() async {
    if (status != StoryListStatus.ready ||
        !hasMore ||
        isLoadingMore ||
        loadMoreError != null) {
      return;
    }

    final generation = _generation;
    isLoadingMore = true;
    notifyListeners();
    try {
      final page = await _fetchPage(_currentPage + 1);
      if (generation != _generation) return;
      _addRemotePage(page);
      usingOfflineData = false;
    } catch (_) {
      if (generation != _generation) return;
      loadMoreError = 'Cerita berikutnya gagal dimuat. Periksa koneksi.';
    } finally {
      if (generation == _generation) {
        isLoadingMore = false;
        notifyListeners();
      }
    }
  }

  Future<void> retryLoadMore() async {
    loadMoreError = null;
    notifyListeners();
    await loadMore();
  }

  Future<Story> detail(Story story) => _repository.getStory(story);

  Future<void> download(Story story) async {
    progress[story.id] = 0;
    downloadErrors.remove(story.id);
    notifyListeners();
    try {
      final detail = await _repository.getStory(story);
      final saved = await _downloads.download(
        detail,
        onProgress: (value) {
          progress[story.id] = value;
          notifyListeners();
        },
      );
      _downloadedStories[saved.id] = saved;
      if (_remoteStories.containsKey(saved.id)) {
        _remoteStories[saved.id] = saved;
      }
      if (usingOfflineData) totalStories = _downloadedStories.length;
      _rebuildStories();
    } catch (e) {
      downloadErrors[story.id] = e.toString();
    } finally {
      progress.remove(story.id);
      notifyListeners();
    }
  }

  Future<void> delete(Story story) async {
    await _downloads.delete(story.id);
    _downloadedStories.remove(story.id);
    if (usingOfflineData) {
      _remoteStories.remove(story.id);
      totalStories = _downloadedStories.length;
    } else {
      _remoteStories[story.id] = story.withoutLocalFiles();
    }
    _rebuildStories();
    notifyListeners();
  }

  Future<void> _loadTotal(int generation) async {
    try {
      final total = await _repository.getStoryCount();
      if (generation != _generation) return;
      totalStories = total;
    } catch (_) {
      if (generation != _generation) return;
      totalStories = _downloadedStories.length;
    }
    notifyListeners();
  }

  Future<void> _loadFirstPage(int generation) async {
    try {
      final page = await _fetchPage(1);
      if (generation != _generation) return;
      _addRemotePage(page);
      status = StoryListStatus.ready;
      usingOfflineData = false;
      error = null;
    } catch (caught) {
      if (generation != _generation) return;
      hasMore = false;
      usingOfflineData = _downloadedStories.isNotEmpty;
      error = caught;
      status = stories.isEmpty ? StoryListStatus.error : StoryListStatus.ready;
    }
    notifyListeners();
  }

  Future<StoryPage> _fetchPage(int page) => _repository.getStoriesPage(
    page: page,
    perPage: pageSize,
    search: search,
    sort: sort.apiValue,
    downloadedStories: _downloadedStories.values,
  );

  void _addRemotePage(StoryPage page) {
    for (final story in page.stories) {
      _remoteStories[story.id] = story;
    }
    _currentPage = page.currentPage;
    hasMore = page.hasNextPage;
    loadMoreError = null;
    _rebuildStories();
  }

  void _rebuildStories() {
    final query = search.toLowerCase();
    final combined = <int, Story>{};
    for (final story in _downloadedStories.values) {
      if (query.isEmpty || story.title.toLowerCase().contains(query)) {
        combined[story.id] = story;
      }
    }
    for (final story in _remoteStories.values) {
      combined[story.id] = story;
    }
    stories = combined.values.toList()..sort(_compareStories);
  }

  int _compareStories(Story a, Story b) {
    switch (sort) {
      case StorySort.titleAsc:
        final title = a.title.toLowerCase().compareTo(b.title.toLowerCase());
        return title != 0 ? title : a.id.compareTo(b.id);
      case StorySort.titleDesc:
        final title = b.title.toLowerCase().compareTo(a.title.toLowerCase());
        return title != 0 ? title : b.id.compareTo(a.id);
      case StorySort.oldest:
        final date = _storyDate(a).compareTo(_storyDate(b));
        return date != 0 ? date : a.id.compareTo(b.id);
      case StorySort.offline:
        if (a.isOffline != b.isOffline) return a.isOffline ? -1 : 1;
        return _compareNewest(a, b);
      case StorySort.newest:
        return _compareNewest(a, b);
    }
  }

  int _compareNewest(Story a, Story b) {
    final date = _storyDate(b).compareTo(_storyDate(a));
    return date != 0 ? date : b.id.compareTo(a.id);
  }

  DateTime _storyDate(Story story) =>
      story.publishedAt ??
      story.createdAt ??
      story.updatedAt ??
      DateTime.fromMillisecondsSinceEpoch(0);
}
