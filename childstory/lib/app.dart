import 'package:flutter/material.dart';

import 'data/story_download_manager.dart';
import 'presentation/story_list_page.dart';
import 'repository/story_repository.dart';
import 'state/story_list_controller.dart';

class StoryApp extends StatefulWidget {
  const StoryApp({
    super.key,
    required this.repository,
    required this.downloadManager,
  });

  final StoryRepository repository;
  final StoryDownloadManager downloadManager;

  @override
  State<StoryApp> createState() => _StoryAppState();
}

class _StoryAppState extends State<StoryApp> {
  late final StoryListController controller;

  @override
  void initState() {
    super.initState();
    controller = StoryListController(
      repository: widget.repository,
      downloads: widget.downloadManager,
    )..load();
  }

  @override
  void dispose() {
    controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => MaterialApp(
    title: 'Cerita Anak',
    debugShowCheckedModeBanner: false,
    theme: ThemeData(
      colorScheme: ColorScheme.fromSeed(
        seedColor: const Color(0xffff8a3d),
        brightness: Brightness.light,
      ),
      useMaterial3: true,
      scaffoldBackgroundColor: const Color(0xfffffbf5),
      appBarTheme: const AppBarTheme(
        centerTitle: false,
        backgroundColor: Colors.transparent,
        foregroundColor: Color(0xff24150f),
        elevation: 0,
      ),
      cardTheme: CardThemeData(
        elevation: 0,
        color: Colors.white,
        surfaceTintColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          textStyle: const TextStyle(fontWeight: FontWeight.w700),
        ),
      ),
      iconButtonTheme: IconButtonThemeData(
        style: IconButton.styleFrom(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
        ),
      ),
    ),
    home: StoryListPage(controller: controller),
  );
}
