import 'story.dart';

class StoryPage {
  const StoryPage({
    required this.stories,
    required this.currentPage,
    required this.lastPage,
    required this.total,
  });

  final List<Story> stories;
  final int currentPage;
  final int lastPage;
  final int total;

  bool get hasNextPage => currentPage < lastPage;

  StoryPage copyWith({List<Story>? stories}) => StoryPage(
    stories: stories ?? this.stories,
    currentPage: currentPage,
    lastPage: lastPage,
    total: total,
  );
}
