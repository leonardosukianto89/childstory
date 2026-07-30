import '../data/local_story_data_source.dart';
import '../data/story_api_client.dart';
import '../model/story.dart';

class StoryRepository {
  StoryRepository({
    required StoryApiClient api,
    required LocalStoryDataSource local,
  }) : _api = api,
       _local = local;

  final StoryApiClient _api;
  final LocalStoryDataSource _local;

  Future<List<Story>> getStories() async {
    final localStories = await _local.readAll();
    final byId = {for (final story in localStories) story.id: story};
    try {
      final remote = await _api.getStories();
      return Future.wait(
        remote.map((story) async {
          final saved = byId[story.id];
          if (saved != null && saved.sameRevision(story)) {
            return saved.copyWith(isOffline: true);
          }
          return _withPreviewImage(story);
        }),
      );
    } catch (_) {
      if (localStories.isNotEmpty) return localStories;
      rethrow;
    }
  }

  Future<Story> getStory(Story summary) async {
    final local = await _local.read(summary.id);
    if (local != null &&
        local.sameRevision(summary) &&
        await _local.filesAreValid(local)) {
      return local;
    }
    try {
      return await _api.getStory(summary.id);
    } catch (_) {
      if (local != null && await _local.filesAreValid(local)) return local;
      rethrow;
    }
  }

  Future<Story> _withPreviewImage(Story story) async {
    if (story.coverUrl.isNotEmpty || story.images.isNotEmpty) return story;
    try {
      final detail = await _api.getStory(story.id);
      return story.copyWith(images: detail.images);
    } catch (_) {
      return story;
    }
  }
}
