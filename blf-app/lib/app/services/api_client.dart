import 'package:dio/dio.dart';
import 'api_exception.dart';
import 'api_urls.dart';

class ApiClient {

  static final Dio dio = Dio(
    BaseOptions(
      baseUrl: ApiUrls.baseurl,
      connectTimeout: const Duration(seconds: 30),
      receiveTimeout: const Duration(seconds: 30),
      headers: {
        "Content-Type": "application/json",
      },
    ),
  );

  static String? token;

  // Initialize Interceptors
  static void init() {
    dio.interceptors.clear();

    dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {

          handler.next(options);
        },

        onResponse: (response, handler) {

          handler.next(response);
        },

        onError: (error, handler) {

          handler.next(error);
        },
      ),
    );
  }

  // ===========================
  // POST METHOD
  // ===========================
  static Future<dynamic> post(
      Map<String, dynamic> data, {
        bool isAuthRequired = false,
      }) async {
    try {

      final options = Options();

      // Optional Authorization Header
      if (isAuthRequired && token != null) {
        options.headers = {
          "Authorization": token,
        };
      }

      final response = await dio.post(
        "",
        data: data,
        options: options,
      );

      return response.data;

    } on DioException catch (e) {
      throw ApiException(
        e.response?.data?["message"] ?? "Server Error",
      );
    }
  }

  // ===========================
  // GET METHOD
  // ===========================
  static Future<dynamic> get(
      String url, {
        bool isAuthRequired = false,
      }) async {
    try {

      final options = Options();

      // Optional Authorization Header
      if (isAuthRequired && token != null) {
        options.headers = {
          "Authorization": token,
        };
      }

      final response = await dio.get(
        url,
        options: options,
      );

      return response.data;

    } on DioException catch (e) {
      throw ApiException(
        e.response?.data?["message"] ?? "Server Error",
      );
    }
  }

}
