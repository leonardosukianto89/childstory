import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';

import '../model/story.dart';
import '../state/story_list_controller.dart';
import 'story_reader_page.dart';

class StoryListPage extends StatelessWidget {
  const StoryListPage({super.key, required this.controller});
  final StoryListController controller;

  @override
  Widget build(BuildContext context) => Scaffold(
    body: ListenableBuilder(
      listenable: controller,
      builder: (context, _) {
        if (controller.status == StoryListStatus.loading) {
          return const _LoadingView();
        }
        if (controller.status == StoryListStatus.error) {
          return _StateView(
            icon: Icons.cloud_off_rounded,
            title: 'Cerita gagal dimuat',
            message: 'Periksa koneksi internet, lalu coba lagi.',
            action: FilledButton.icon(
              onPressed: controller.load,
              icon: const Icon(Icons.refresh_rounded),
              label: const Text('Coba lagi'),
            ),
          );
        }
        if (controller.stories.isEmpty) {
          return const _StateView(
            icon: Icons.menu_book_rounded,
            title: 'Rak cerita masih kosong',
            message: 'Cerita yang tersedia akan muncul di sini.',
          );
        }

        final offlineCount = controller.stories
            .where((story) => story.isOffline)
            .length;
        return RefreshIndicator(
          onRefresh: controller.load,
          child: CustomScrollView(
            slivers: [
              SliverToBoxAdapter(
                child: _Header(
                  totalStories: controller.stories.length,
                  offlineStories: offlineCount,
                ),
              ),
              SliverPadding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
                sliver: SliverList.separated(
                  itemCount: controller.stories.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 12),
                  itemBuilder: (context, index) => _StoryCard(
                    story: controller.stories[index],
                    controller: controller,
                  ),
                ),
              ),
            ],
          ),
        );
      },
    ),
  );
}

class _Header extends StatelessWidget {
  const _Header({required this.totalStories, required this.offlineStories});

  final int totalStories;
  final int offlineStories;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 16, 16, 18),
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xffffb36c), Color(0xffff7f50)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: const Color(0xffff8a3d).withValues(alpha: 0.22),
            blurRadius: 24,
            offset: const Offset(0, 12),
          ),
        ],
      ),
      child: SafeArea(
        bottom: false,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(Icons.auto_stories_rounded, color: scheme.onPrimary, size: 34),
            const SizedBox(height: 18),
            Text(
              'Child Story',
              style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                color: scheme.onPrimary,
                fontWeight: FontWeight.w900,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              'Pilih cerita, simpan untuk offline, lalu lanjut membaca dengan nyaman.',
              style: Theme.of(context).textTheme.bodyLarge?.copyWith(
                color: scheme.onPrimary.withValues(alpha: 0.92),
              ),
            ),
            const SizedBox(height: 18),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                _HeaderPill(
                  icon: Icons.library_books_rounded,
                  label: '$totalStories cerita',
                ),
                _HeaderPill(
                  icon: Icons.offline_pin_rounded,
                  label: '$offlineStories offline',
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _HeaderPill extends StatelessWidget {
  const _HeaderPill({required this.icon, required this.label});

  final IconData icon;
  final String label;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(
      color: Colors.white.withValues(alpha: 0.22),
      borderRadius: BorderRadius.circular(8),
      border: Border.all(color: Colors.white.withValues(alpha: 0.35)),
    ),
    child: Padding(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, color: Colors.white, size: 18),
          const SizedBox(width: 6),
          Text(
            label,
            style: const TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w800,
            ),
          ),
        ],
      ),
    ),
  );
}

class _StoryCard extends StatelessWidget {
  const _StoryCard({required this.story, required this.controller});
  final Story story;
  final StoryListController controller;

  @override
  Widget build(BuildContext context) {
    final progress = controller.progress[story.id];
    final downloadError = controller.downloadErrors[story.id];
    final isDownloading = progress != null;
    final scheme = Theme.of(context).colorScheme;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => _openStory(context),
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _CoverImage(story: story),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Expanded(
                          child: Text(
                            story.title,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: Theme.of(context).textTheme.titleMedium
                                ?.copyWith(
                                  fontWeight: FontWeight.w900,
                                  color: const Color(0xff24150f),
                                ),
                          ),
                        ),
                        const SizedBox(width: 6),
                        _OfflineBadge(isOffline: story.isOffline),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Text(
                      story.isOffline
                          ? 'Siap dibaca tanpa internet'
                          : 'Download agar tetap bisa dibaca offline',
                      key: Key('offline-${story.id}'),
                      style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                        color: Colors.black.withValues(alpha: 0.62),
                      ),
                    ),
                    if (isDownloading) ...[
                      const SizedBox(height: 12),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(8),
                        child: LinearProgressIndicator(
                          minHeight: 8,
                          value: progress,
                          backgroundColor: scheme.primaryContainer,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        'Mengunduh ${(progress * 100).round()}%',
                        style: Theme.of(context).textTheme.labelMedium
                            ?.copyWith(
                              color: scheme.primary,
                              fontWeight: FontWeight.w800,
                            ),
                      ),
                    ],
                    if (downloadError != null) ...[
                      const SizedBox(height: 10),
                      _DownloadError(
                        message: downloadError,
                        onRetry: () => controller.download(story),
                      ),
                    ],
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        FilledButton.icon(
                          onPressed: _openStoryButton(context),
                          icon: const Icon(Icons.play_arrow_rounded),
                          label: const Text('Baca'),
                        ),
                        const SizedBox(width: 8),
                        if (!isDownloading)
                          IconButton.filledTonal(
                            tooltip: story.isOffline
                                ? 'Hapus download'
                                : 'Download',
                            onPressed: story.isOffline
                                ? () => controller.delete(story)
                                : () => controller.download(story),
                            icon: Icon(
                              story.isOffline
                                  ? Icons.delete_outline_rounded
                                  : Icons.download_rounded,
                            ),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  VoidCallback? _openStoryButton(BuildContext context) =>
      () => _openStory(context);

  Future<void> _openStory(BuildContext context) async {
    try {
      final detail = await controller.detail(story);
      if (context.mounted) {
        await Navigator.push(
          context,
          MaterialPageRoute(builder: (_) => StoryReaderPage(story: detail)),
        );
      }
    } catch (_) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Cerita tidak dapat dibuka.')),
        );
      }
    }
  }
}

class _CoverImage extends StatelessWidget {
  const _CoverImage({required this.story});

  final Story story;

  @override
  Widget build(BuildContext context) => Hero(
    tag: 'story-cover-${story.id}',
    child: ClipRRect(
      borderRadius: BorderRadius.circular(8),
      child: SizedBox(
        width: 104,
        height: 128,
        child: story.coverUrl.isEmpty
            ? const ColoredBox(
                color: Color(0xffffeadb),
                child: Icon(
                  Icons.auto_stories_rounded,
                  color: Color(0xffff7f50),
                  size: 34,
                ),
              )
            : CachedNetworkImage(
                imageUrl: story.coverUrl,
                fit: BoxFit.cover,
                placeholder: (_, __) => const ColoredBox(
                  color: Color(0xffffeadb),
                  child: Center(child: CircularProgressIndicator()),
                ),
                errorWidget: (_, __, ___) => const ColoredBox(
                  color: Color(0xffffeadb),
                  child: Icon(Icons.broken_image_rounded),
                ),
              ),
      ),
    ),
  );
}

class _OfflineBadge extends StatelessWidget {
  const _OfflineBadge({required this.isOffline});

  final bool isOffline;

  @override
  Widget build(BuildContext context) {
    final color = isOffline ? const Color(0xff1d8f5f) : const Color(0xff7b6254);
    return DecoratedBox(
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              isOffline ? Icons.offline_pin_rounded : Icons.wifi_rounded,
              color: color,
              size: 16,
            ),
            const SizedBox(width: 4),
            Text(
              isOffline ? 'Offline' : 'Online',
              style: TextStyle(
                color: color,
                fontWeight: FontWeight.w900,
                fontSize: 12,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _DownloadError extends StatelessWidget {
  const _DownloadError({required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(10),
    decoration: BoxDecoration(
      color: Theme.of(
        context,
      ).colorScheme.errorContainer.withValues(alpha: 0.5),
      borderRadius: BorderRadius.circular(8),
    ),
    child: Row(
      children: [
        Icon(
          Icons.error_outline_rounded,
          color: Theme.of(context).colorScheme.error,
          size: 18,
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            message,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: Theme.of(context).textTheme.bodySmall,
          ),
        ),
        TextButton(onPressed: onRetry, child: const Text('Retry')),
      ],
    ),
  );
}

class _LoadingView extends StatelessWidget {
  const _LoadingView();

  @override
  Widget build(BuildContext context) => CustomScrollView(
    slivers: [
      const SliverToBoxAdapter(
        child: _Header(totalStories: 0, offlineStories: 0),
      ),
      SliverPadding(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
        sliver: SliverList.separated(
          itemBuilder: (_, __) => const _LoadingCard(),
          separatorBuilder: (_, __) => const SizedBox(height: 12),
          itemCount: 4,
        ),
      ),
    ],
  );
}

class _LoadingCard extends StatelessWidget {
  const _LoadingCard();

  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(12),
      child: Row(
        children: [
          Container(
            width: 104,
            height: 128,
            decoration: BoxDecoration(
              color: const Color(0xffffeadb),
              borderRadius: BorderRadius.circular(8),
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _SkeletonLine(widthFactor: 0.72),
                const SizedBox(height: 10),
                _SkeletonLine(widthFactor: 0.95),
                const SizedBox(height: 10),
                _SkeletonLine(widthFactor: 0.45),
              ],
            ),
          ),
        ],
      ),
    ),
  );
}

class _SkeletonLine extends StatelessWidget {
  const _SkeletonLine({required this.widthFactor});

  final double widthFactor;

  @override
  Widget build(BuildContext context) => FractionallySizedBox(
    alignment: Alignment.centerLeft,
    widthFactor: widthFactor,
    child: Container(
      height: 14,
      decoration: BoxDecoration(
        color: const Color(0xffffeadb),
        borderRadius: BorderRadius.circular(8),
      ),
    ),
  );
}

class _StateView extends StatelessWidget {
  const _StateView({
    required this.icon,
    required this.title,
    required this.message,
    this.action,
  });

  final IconData icon;
  final String title;
  final String message;
  final Widget? action;

  @override
  Widget build(BuildContext context) => SafeArea(
    child: Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 82,
              height: 82,
              decoration: BoxDecoration(
                color: const Color(0xffffeadb),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Icon(icon, size: 38, color: const Color(0xffff7f50)),
            ),
            const SizedBox(height: 18),
            Text(
              title,
              textAlign: TextAlign.center,
              style: Theme.of(
                context,
              ).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w900),
            ),
            const SizedBox(height: 8),
            Text(
              message,
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                color: Colors.black.withValues(alpha: 0.62),
              ),
            ),
            if (action != null) ...[const SizedBox(height: 18), action!],
          ],
        ),
      ),
    ),
  );
}
