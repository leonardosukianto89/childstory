import 'dart:convert';
import 'dart:io';

import 'package:path_provider/path_provider.dart';

import '../model/story.dart';

class LocalStoryDataSource {
  LocalStoryDataSource({Future<Directory> Function()? documentsDirectory})
    : _documentsDirectory =
          documentsDirectory ?? getApplicationDocumentsDirectory;

  final Future<Directory> Function() _documentsDirectory;

  Future<Directory> storyDirectory(int id) async {
    final root = await _documentsDirectory();
    return Directory(
      '${root.path}${Platform.pathSeparator}stories${Platform.pathSeparator}$id',
    );
  }

  Future<File> metadataFile(int id) async => File(
    '${(await storyDirectory(id)).path}${Platform.pathSeparator}story.json',
  );

  Future<void> save(Story story) async {
    final file = await metadataFile(story.id);
    await file.parent.create(recursive: true);
    await file.writeAsString(jsonEncode(story.toJson()), flush: true);
  }

  Future<Story?> read(int id) async {
    final file = await metadataFile(id);
    if (!await file.exists()) return null;
    try {
      return Story.fromJson(
        Map<String, dynamic>.from(jsonDecode(await file.readAsString()) as Map),
      ).copyWith(isOffline: true);
    } catch (_) {
      return null;
    }
  }

  Future<List<Story>> readAll() async {
    final root = await _documentsDirectory();
    final storiesRoot = Directory(
      '${root.path}${Platform.pathSeparator}stories',
    );
    if (!await storiesRoot.exists()) return [];
    final result = <Story>[];
    await for (final entity in storiesRoot.list()) {
      if (entity is Directory) {
        final id = int.tryParse(entity.path.split(Platform.pathSeparator).last);
        if (id != null) {
          final story = await read(id);
          if (story != null && await filesAreValid(story)) result.add(story);
        }
      }
    }
    return result;
  }

  Future<bool> filesAreValid(Story story) async {
    if (story.images.isEmpty) return false;
    for (final image in story.images) {
      final path = image.localPath;
      if (path == null) return false;
      final file = File(path);
      if (!await file.exists() || await file.length() == 0) return false;
    }
    return true;
  }

  Future<void> delete(int id) async {
    final directory = await storyDirectory(id);
    if (await directory.exists()) await directory.delete(recursive: true);
  }
}
