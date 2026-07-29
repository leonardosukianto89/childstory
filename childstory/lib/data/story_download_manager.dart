import 'dart:io';

import 'package:dio/dio.dart';
import 'package:path/path.dart' as path;

import '../model/story.dart';
import 'local_story_data_source.dart';

class DownloadException implements Exception {
  const DownloadException(this.message);
  final String message;
  @override
  String toString() => message;
}

class StoryDownloadManager {
  StoryDownloadManager({required LocalStoryDataSource local, Dio? dio})
    : _local = local,
      _dio = dio ?? Dio();

  final LocalStoryDataSource _local;
  final Dio _dio;

  Future<Story> download(
    Story story, {
    void Function(double progress)? onProgress,
  }) async {
    if (story.images.isEmpty) {
      throw const DownloadException('Cerita tidak memiliki gambar.');
    }
    final directory = await _local.storyDirectory(story.id);
    await directory.create(recursive: true);
    final downloaded = <StoryImage>[];
    try {
      for (var i = 0; i < story.images.length; i++) {
        final image = story.images[i];
        if (image.url.isEmpty) {
          throw const DownloadException('URL gambar cerita tidak tersedia.');
        }
        final extension = path.extension(Uri.parse(image.url).path);
        final finalFile = File(
          '${directory.path}${Platform.pathSeparator}${image.order}_${image.id}${extension.isEmpty ? '.img' : extension}',
        );
        final partial = File('${finalFile.path}.part');
        await _dio.download(
          image.url,
          partial.path,
          options: Options(
            followRedirects: true,
            validateStatus: (status) =>
                status != null && status >= 200 && status < 300,
          ),
        );
        if (!await partial.exists() || await partial.length() == 0) {
          throw const DownloadException('Berkas unduhan kosong.');
        }
        await partial.rename(finalFile.path);
        downloaded.add(image.copyWith(localPath: finalFile.path));
        onProgress?.call((i + 1) / story.images.length);
      }
      final offline = story.copyWith(images: downloaded, isOffline: true);
      await _local.save(offline);
      if (!await _local.filesAreValid(offline)) {
        throw const DownloadException('Validasi unduhan gagal.');
      }
      return offline;
    } on FileSystemException catch (_) {
      await _local.delete(story.id);
      throw const DownloadException(
        'Ruang penyimpanan tidak cukup atau tidak dapat ditulis.',
      );
    } on DioException catch (error) {
      await _local.delete(story.id);
      if (error.response?.statusCode == 404) {
        throw const DownloadException(
          'Gambar cerita tidak ditemukan di server.',
        );
      }
      throw const DownloadException('Jaringan terputus saat mengunduh.');
    } catch (_) {
      await _local.delete(story.id);
      rethrow;
    }
  }

  Future<void> delete(int storyId) => _local.delete(storyId);
}
