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
    duration: const Duration(milliseconds: 250),
    curve: Curves.easeOut,
  );

  @override
  Widget build(BuildContext context) {
    final images = widget.story.images;
    return Scaffold(
      appBar: AppBar(title: Text(widget.story.title)),
      body: images.isEmpty
          ? const Center(child: Text('Cerita belum memiliki gambar.'))
          : Column(
              children: [
                Expanded(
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
                    itemBuilder: (_, i) {
                      final image = images[i];
                      return InteractiveViewer(
                        child:
                            widget.imageBuilder?.call(image) ??
                            (image.localPath != null
                                ? Image.file(
                                    File(image.localPath!),
                                    fit: BoxFit.contain,
                                  )
                                : CachedNetworkImage(
                                    imageUrl: image.url,
                                    fit: BoxFit.contain,
                                    placeholder: (_, __) => const Center(
                                      child: CircularProgressIndicator(),
                                    ),
                                    errorWidget: (_, __, ___) => const Center(
                                      child: Icon(Icons.broken_image),
                                    ),
                                  )),
                      );
                    },
                  ),
                ),
                SafeArea(
                  top: false,
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Row(
                      children: [
                        FilledButton.tonal(
                          key: const Key('previous'),
                          onPressed: index == 0 ? null : () => _move(index - 1),
                          child: const Text('Previous'),
                        ),
                        Expanded(
                          child: Text(
                            '${index + 1} / ${images.length}',
                            key: const Key('page-number'),
                            textAlign: TextAlign.center,
                          ),
                        ),
                        FilledButton(
                          key: const Key('next'),
                          onPressed: index == images.length - 1
                              ? null
                              : () => _move(index + 1),
                          child: Text(
                            index == images.length - 1 ? 'Selesai' : 'Next',
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
    );
  }
}
