import 'package:dio/dio.dart';

import '../model/story.dart';
import '../model/story_page.dart';

class StoryApiClient {
  StoryApiClient({
    required String baseUrl,
    required String mediaBaseUrl,
    Dio? dio,
  }) : _dio =
           dio ??
           Dio(
             BaseOptions(
               baseUrl: baseUrl,
               connectTimeout: const Duration(seconds: 15),
               receiveTimeout: const Duration(seconds: 30),
             ),
           ),
       _mediaBaseUri = Uri.parse(mediaBaseUrl);

  final Dio _dio;
  final Uri _mediaBaseUri;

  Future<StoryPage> getStories({
    int page = 1,
    int perPage = 10,
    String search = '',
    String sort = 'newest',
  }) async {
    final response = await _dio.get(
      '/stories',
      queryParameters: {
        'page': page,
        'per_page': perPage,
        'sort': sort,
        if (search.trim().isNotEmpty) 'search': search.trim(),
      },
    );
    final body = response.data;
    final raw = body is Map ? (body['data'] ?? body['stories']) : body;
    if (raw is! List) throw const FormatException('Invalid story list');
    final stories = raw
        .whereType<Map>()
        .map((item) => Story.fromJson(_withAbsoluteImageUrls(item)))
        .toList();
    final meta = body is Map && body['meta'] is Map
        ? Map<String, dynamic>.from(body['meta'] as Map)
        : const <String, dynamic>{};
    final currentPage = _asInt(meta['current_page'], fallback: page);
    final lastPage = _asInt(meta['last_page'], fallback: currentPage);

    return StoryPage(
      stories: stories,
      currentPage: currentPage,
      lastPage: lastPage,
      total: _asInt(meta['total'], fallback: stories.length),
    );
  }

  Future<int> getStoryCount() async {
    final response = await _dio.get('/stories/count');
    final body = response.data;
    final raw = body is Map && body['data'] is Map
        ? (body['data'] as Map)['total']
        : body is Map
        ? body['total']
        : null;
    final total = _asInt(raw, fallback: -1);
    if (total < 0) throw const FormatException('Invalid story count');
    return total;
  }

  Future<Story> getStory(int id) async {
    final response = await _dio.get('/stories/$id');
    final body = response.data;
    final raw = body is Map && body['data'] is Map ? body['data'] : body;
    if (raw is! Map) throw const FormatException('Invalid story detail');
    return Story.fromJson(_withAbsoluteImageUrls(raw));
  }

  Map<String, dynamic> _withAbsoluteImageUrls(Map item) {
    final json = Map<String, dynamic>.from(item);
    for (final key in const ['cover_url', 'cover', 'cover_image']) {
      if (json[key] != null) {
        json[key] = _absoluteUrl(json[key].toString());
      }
    }

    final images = json['images'] ?? json['story_images'];
    if (images is List) {
      json['images'] = images.whereType<Map>().map((image) {
        final normalized = Map<String, dynamic>.from(image);
        for (final key in const ['url', 'image_url', 'path']) {
          if (normalized[key] != null) {
            normalized[key] = _absoluteUrl(normalized[key].toString());
          }
        }
        return normalized;
      }).toList();
    }

    return json;
  }

  String _absoluteUrl(String value) {
    if (value.isEmpty) return value;
    final uri = Uri.tryParse(value);
    if (uri != null && uri.hasScheme) return value;
    return _mediaBaseUri.resolve(value).toString();
  }
}

int _asInt(Object? value, {required int fallback}) =>
    value is int ? value : int.tryParse('$value') ?? fallback;
