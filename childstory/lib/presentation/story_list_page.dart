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
    appBar: AppBar(title: const Text('Cerita Anak')),
    body: ListenableBuilder(
      listenable: controller,
      builder: (context, _) {
        if (controller.status == StoryListStatus.loading) {
          return const Center(child: CircularProgressIndicator());
        }
        if (controller.status == StoryListStatus.error) {
          return _Message(
            text: 'Cerita gagal dimuat.\nPeriksa koneksi internet.',
            button: FilledButton(
              onPressed: controller.load,
              child: const Text('Coba lagi'),
            ),
          );
        }
        if (controller.stories.isEmpty) {
          return const _Message(text: 'Belum ada cerita.');
        }
        return RefreshIndicator(
          onRefresh: controller.load,
          child: ListView.builder(
            padding: const EdgeInsets.all(12),
            itemCount: controller.stories.length,
            itemBuilder: (context, index) => _StoryCard(
              story: controller.stories[index],
              controller: controller,
            ),
          ),
        );
      },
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
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () async {
          try {
            final detail = await controller.detail(story);
            if (context.mounted) {
              await Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => StoryReaderPage(story: detail),
                ),
              );
            }
          } catch (_) {
            if (context.mounted) {
              ScaffoldMessenger.of(context).showSnackBar(
                const SnackBar(content: Text('Cerita tidak dapat dibuka.')),
              );
            }
          }
        },
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            children: [
              SizedBox(
                width: 96,
                height: 72,
                child: story.coverUrl.isEmpty
                    ? const ColoredBox(
                        color: Color(0xffeeeeee),
                        child: Icon(Icons.auto_stories),
                      )
                    : CachedNetworkImage(
                        imageUrl: story.coverUrl,
                        fit: BoxFit.cover,
                        errorWidget: (_, __, ___) =>
                            const Icon(Icons.broken_image),
                      ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      story.title,
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                    const SizedBox(height: 4),
                    Text(
                      story.isOffline ? 'Tersedia offline' : 'Online saja',
                      key: Key('offline-${story.id}'),
                    ),
                    if (progress != null) ...[
                      const SizedBox(height: 8),
                      LinearProgressIndicator(value: progress),
                    ],
                    if (downloadError != null)
                      Text(
                        downloadError,
                        style: const TextStyle(color: Colors.red),
                      ),
                  ],
                ),
              ),
              if (progress == null)
                IconButton(
                  tooltip: story.isOffline ? 'Hapus download' : 'Download',
                  onPressed: story.isOffline
                      ? () => controller.delete(story)
                      : () => controller.download(story),
                  icon: Icon(
                    story.isOffline ? Icons.delete_outline : Icons.download,
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Message extends StatelessWidget {
  const _Message({required this.text, this.button});
  final String text;
  final Widget? button;

  @override
  Widget build(BuildContext context) => Center(
    child: Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(text, textAlign: TextAlign.center),
        if (button != null) ...[const SizedBox(height: 12), button!],
      ],
    ),
  );
}
