class StoryImage {
  const StoryImage({
    required this.id,
    required this.url,
    required this.order,
    this.localPath,
  });

  final int id;
  final String url;
  final int order;
  final String? localPath;

  factory StoryImage.fromJson(Map<String, dynamic> json) => StoryImage(
    id: _asInt(json['id']),
    url: (json['url'] ?? json['image_url'] ?? json['path'] ?? '').toString(),
    order: _asInt(json['order'] ?? json['position'] ?? json['sort_order']),
    localPath: json['local_path']?.toString(),
  );

  Map<String, dynamic> toJson() => {
    'id': id,
    'url': url,
    'order': order,
    if (localPath != null) 'local_path': localPath,
  };

  StoryImage copyWith({String? localPath}) =>
      StoryImage(id: id, url: url, order: order, localPath: localPath);

  StoryImage withoutLocalPath() => StoryImage(id: id, url: url, order: order);
}

class Story {
  Story({
    required this.id,
    required this.slug,
    required this.title,
    required this.coverUrl,
    required this.version,
    required this.createdAt,
    required this.publishedAt,
    required this.updatedAt,
    required List<StoryImage> images,
    this.isOffline = false,
  }) : images = [...images]..sort((a, b) => a.order.compareTo(b.order));

  final int id;
  final String slug;
  final String title;
  final String coverUrl;
  final String version;
  final DateTime? createdAt;
  final DateTime? publishedAt;
  final DateTime? updatedAt;
  final List<StoryImage> images;
  final bool isOffline;

  factory Story.fromJson(Map<String, dynamic> json) => Story(
    id: _asInt(json['id']),
    slug: (json['slug'] ?? '').toString(),
    title: (json['title'] ?? json['judul'] ?? '').toString(),
    coverUrl: (json['cover_url'] ?? json['cover'] ?? json['cover_image'] ?? '')
        .toString(),
    version: (json['version'] ?? '').toString(),
    createdAt: DateTime.tryParse((json['created_at'] ?? '').toString()),
    publishedAt: DateTime.tryParse((json['published_at'] ?? '').toString()),
    updatedAt: DateTime.tryParse((json['updated_at'] ?? '').toString()),
    images: ((json['images'] ?? json['story_images'] ?? const []) as List)
        .whereType<Map>()
        .map((item) => StoryImage.fromJson(Map<String, dynamic>.from(item)))
        .toList(),
    isOffline: json['is_offline'] == true,
  );

  Map<String, dynamic> toJson() => {
    'id': id,
    'slug': slug,
    'title': title,
    'cover_url': coverUrl,
    'version': version,
    'created_at': createdAt?.toIso8601String(),
    'published_at': publishedAt?.toIso8601String(),
    'updated_at': updatedAt?.toIso8601String(),
    'images': images.map((image) => image.toJson()).toList(),
    'is_offline': isOffline,
  };

  Story copyWith({List<StoryImage>? images, bool? isOffline}) => Story(
    id: id,
    slug: slug,
    title: title,
    coverUrl: coverUrl,
    version: version,
    createdAt: createdAt,
    publishedAt: publishedAt,
    updatedAt: updatedAt,
    images: images ?? this.images,
    isOffline: isOffline ?? this.isOffline,
  );

  Story withoutLocalFiles() => copyWith(
    images: images.map((image) => image.withoutLocalPath()).toList(),
    isOffline: false,
  );

  bool sameRevision(Story other) =>
      version == other.version && updatedAt == other.updatedAt;
}

int _asInt(Object? value) => value is int ? value : int.tryParse('$value') ?? 0;
