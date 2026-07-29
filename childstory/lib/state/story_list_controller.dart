import 'package:flutter/foundation.dart';

import '../data/story_download_manager.dart';
import '../model/story.dart';
import '../repository/story_repository.dart';

enum StoryListStatus { loading, ready, error }

class StoryListController extends ChangeNotifier {
  StoryListController({
    required StoryRepository repository,
    required StoryDownloadManager downloads,
  }) : _repository = repository,
       _downloads = downloads;

  final StoryRepository _repository;
  final StoryDownloadManager _downloads;
  StoryListStatus status = StoryListStatus.loading;
  List<Story> stories = [];
  Object? error;
  final Map<int, double> progress = {};
  final Map<int, String> downloadErrors = {};

  Future<void> load() async {
    status = StoryListStatus.loading;
    error = null;
    notifyListeners();
    try {
      stories = await _repository.getStories();
      status = StoryListStatus.ready;
    } catch (e) {
      error = e;
      status = StoryListStatus.error;
    }
    notifyListeners();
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
      stories = stories
          .map((item) => item.id == story.id ? saved : item)
          .toList();
    } catch (e) {
      downloadErrors[story.id] = e.toString();
    } finally {
      progress.remove(story.id);
      notifyListeners();
    }
  }

  Future<void> delete(Story story) async {
    await _downloads.delete(story.id);
    stories = stories
        .map(
          (item) =>
              item.id == story.id ? item.copyWith(isOffline: false) : item,
        )
        .toList();
    notifyListeners();
  }
}
