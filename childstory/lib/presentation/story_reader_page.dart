import 'dart:io';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';

import '../model/story.dart';

class StoryReaderPage extends StatefulWidget {
  const StoryReaderPage({super.key, required this.story, this.imageBuilder});

  final Story story;
  final Widget Function(StoryImage image)? imageBuilder;

  @override
  State<StoryReaderPage> createState() => _StoryReaderPageState();
}

class _StoryReaderPageState extends State<StoryReaderPage> {
  late final PageController _pages;
  int index = 0;

  @override
  void initState() {
    super.initState();
    _pages = PageController();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (widget.imageBuilder == null && widget.story.images.length > 1) {
      _preload(widget.story.images[1]);
    }
  }

  void _preload(StoryImage image) {
    final provider = image.localPath == null
        ? CachedNetworkImageProvider(image.url)
        : FileImage(File(image.localPath!)) as ImageProvider;
    precacheImage(provider, context).catchError((Object _) {});
  }

  @override
  void dispose() {
    _pages.dispose();
    super.dispose();
  }

  void _move(int target) => _pages.animateToPage(
    target,
    duration: const Duration(milliseconds: 280),
    curve: Curves.easeOutCubic,
  );

  @override
  Widget build(BuildContext context) {
    final images = widget.story.images;
    final isLastPage = images.isNotEmpty && index == images.length - 1;

    return Scaffold(
      backgroundColor: const Color(0xff201512),
      appBar: AppBar(
        foregroundColor: Colors.white,
        title: Text(
          widget.story.title,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
        ),
        actions: [
          if (images.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(right: 12),
              child: Center(
                child: _PageChip(current: index + 1, total: images.length),
              ),
            ),
        ],
      ),
      body: images.isEmpty
          ? const _EmptyReader()
          : Column(
              children: [
                Expanded(
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(14, 8, 14, 10),
                    child: DecoratedBox(
                      decoration: BoxDecoration(
                        color: const Color(0xfffffbf5),
                        borderRadius: BorderRadius.circular(8),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.28),
                            blurRadius: 22,
                            offset: const Offset(0, 12),
                          ),
                        ],
                      ),
                      child: ClipRRect(
                        borderRadius: BorderRadius.circular(8),
                        child: PageView.builder(
                          controller: _pages,
                          itemCount: images.length,
                          onPageChanged: (value) {
                            setState(() => index = value);
                            if (widget.imageBuilder == null &&
                                value + 1 < images.length) {
                              _preload(images[value + 1]);
                            }
                          },
                          itemBuilder: (_, i) => _ReaderImage(
                            image: images[i],
                            imageBuilder: widget.imageBuilder,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
                SafeArea(
                  top: false,
                  child: _ReaderControls(
                    index: index,
                    total: images.length,
                    isLastPage: isLastPage,
                    onPrevious: index == 0 ? null : () => _move(index - 1),
                    onNext: isLastPage ? null : () => _move(index + 1),
                  ),
                ),
              ],
            ),
    );
  }
}

class _ReaderImage extends StatelessWidget {
  const _ReaderImage({required this.image, required this.imageBuilder});

  final StoryImage image;
  final Widget Function(StoryImage image)? imageBuilder;

  @override
  Widget build(BuildContext context) => InteractiveViewer(
    minScale: 1,
    maxScale: 3.5,
    child:
        imageBuilder?.call(image) ??
        (image.localPath != null
            ? Image.file(File(image.localPath!), fit: BoxFit.contain)
            : CachedNetworkImage(
                imageUrl: image.url,
                fit: BoxFit.contain,
                placeholder: (_, __) => const _ImagePlaceholder(),
                errorWidget: (_, __, ___) => const _ImageError(),
              )),
  );
}

class _ReaderControls extends StatelessWidget {
  const _ReaderControls({
    required this.index,
    required this.total,
    required this.isLastPage,
    required this.onPrevious,
    required this.onNext,
  });

  final int index;
  final int total;
  final bool isLastPage;
  final VoidCallback? onPrevious;
  final VoidCallback? onNext;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(14, 6, 14, 14),
    child: Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(8),
          child: LinearProgressIndicator(
            value: total == 0 ? 0 : (index + 1) / total,
            minHeight: 8,
            backgroundColor: Colors.white.withValues(alpha: 0.22),
            color: const Color(0xffffb36c),
          ),
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            FilledButton.tonalIcon(
              key: const Key('previous'),
              onPressed: onPrevious,
              icon: const Icon(Icons.chevron_left_rounded),
              label: const Text('Previous'),
            ),
            Expanded(
              child: Text(
                '${index + 1} / $total',
                key: const Key('page-number'),
                textAlign: TextAlign.center,
                style: const TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.w900,
                ),
              ),
            ),
            FilledButton.icon(
              key: const Key('next'),
              onPressed: onNext,
              icon: Icon(
                isLastPage
                    ? Icons.check_circle_rounded
                    : Icons.chevron_right_rounded,
              ),
              label: Text(isLastPage ? 'Selesai' : 'Next'),
            ),
          ],
        ),
      ],
    ),
  );
}

class _PageChip extends StatelessWidget {
  const _PageChip({required this.current, required this.total});

  final int current;
  final int total;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(
      color: Colors.white.withValues(alpha: 0.14),
      borderRadius: BorderRadius.circular(8),
      border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
    ),
    child: Padding(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      child: Text(
        '$current/$total',
        style: const TextStyle(
          color: Colors.white,
          fontWeight: FontWeight.w900,
        ),
      ),
    ),
  );
}

class _ImagePlaceholder extends StatelessWidget {
  const _ImagePlaceholder();

  @override
  Widget build(BuildContext context) => const Center(
    child: SizedBox(
      width: 42,
      height: 42,
      child: CircularProgressIndicator(strokeWidth: 3),
    ),
  );
}

class _ImageError extends StatelessWidget {
  const _ImageError();

  @override
  Widget build(BuildContext context) => Center(
    child: Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(
          Icons.broken_image_rounded,
          size: 42,
          color: Theme.of(context).colorScheme.error,
        ),
        const SizedBox(height: 10),
        const Text('Gambar tidak dapat dimuat.'),
      ],
    ),
  );
}

class _EmptyReader extends StatelessWidget {
  const _EmptyReader();

  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 82,
            height: 82,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(8),
            ),
            child: const Icon(
              Icons.image_not_supported_rounded,
              color: Colors.white,
              size: 38,
            ),
          ),
          const SizedBox(height: 18),
          const Text(
            'Cerita belum memiliki gambar.',
            textAlign: TextAlign.center,
            style: TextStyle(
              color: Colors.white,
              fontSize: 18,
              fontWeight: FontWeight.w900,
            ),
          ),
        ],
      ),
    ),
  );
}
