import '../data/local_story_data_source.dart';
import '../data/story_api_client.dart';
import '../model/story.dart';
import '../model/story_page.dart';

class StoryRepository {
  StoryRepository({
    required StoryApiClient api,
    required LocalStoryDataSource local,
  }) : _api = api,
       _local = local;

  final StoryApiClient _api;
  final LocalStoryDataSource _local;

  Future<List<Story>> getDownloadedStories() => _local.readAll();

  Future<int> getStoryCount() => _api.getStoryCount();

  Future<StoryPage> getStoriesPage({
    required int page,
    required int perPage,
    required String search,
    required String sort,
    required Iterable<Story> downloadedStories,
  }) async {
    final downloadedById = {
      for (final story in downloadedStories) story.id: story,
    };
    final remotePage = await _api.getStories(
      page: page,
      perPage: perPage,
      search: search,
      sort: sort,
    );
    final stories = await Future.wait(
      remotePage.stories.map((story) async {
        final saved = downloadedById[story.id];
        if (saved != null && saved.sameRevision(story)) {
          return saved.copyWith(isOffline: true);
        }
        return _withPreviewImage(story);
      }),
    );
    return remotePage.copyWith(stories: stories);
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
