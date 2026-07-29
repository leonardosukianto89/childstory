import 'package:dio/dio.dart';

import '../model/story.dart';

class StoryApiClient {
  StoryApiClient({required String baseUrl, Dio? dio})
    : _dio =
          dio ??
          Dio(
            BaseOptions(
              baseUrl: baseUrl,
              connectTimeout: const Duration(seconds: 15),
              receiveTimeout: const Duration(seconds: 30),
            ),
          );

  final Dio _dio;

  Future<List<Story>> getStories() async {
    final response = await _dio.get('/stories');
    final body = response.data;
    final raw = body is Map ? (body['data'] ?? body['stories']) : body;
    if (raw is! List) throw const FormatException('Invalid story list');
    return raw
        .whereType<Map>()
        .map((item) => Story.fromJson(Map<String, dynamic>.from(item)))
        .toList();
  }

  Future<Story> getStory(int id) async {
    final response = await _dio.get('/stories/$id');
    final body = response.data;
    final raw = body is Map && body['data'] is Map ? body['data'] : body;
    if (raw is! Map) throw const FormatException('Invalid story detail');
    return Story.fromJson(Map<String, dynamic>.from(raw));
  }
}
