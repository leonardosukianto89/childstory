import 'package:flutter/material.dart';

import 'app.dart';
import 'config/app_config.dart';
import 'data/local_story_data_source.dart';
import 'data/story_api_client.dart';
import 'data/story_download_manager.dart';
import 'repository/story_repository.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  final local = LocalStoryDataSource();
  runApp(
    StoryApp(
      repository: StoryRepository(
        api: StoryApiClient(
          baseUrl: AppConfig.apiBaseUrl,
          mediaBaseUrl: AppConfig.mediaBaseUrl,
        ),
        local: local,
      ),
      downloadManager: StoryDownloadManager(local: local),
    ),
  );
}
