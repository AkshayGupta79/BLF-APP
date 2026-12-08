import 'dart:io';
import 'package:get/get.dart';
import 'package:image_picker/image_picker.dart';
import '../../../utils/app_loader.dart';
import '../../../utils/app_snackbar.dart';
import '../../../utils/image_utils.dart';
import '../../services/app_session.dart';
import 'gallery_api.dart';

class GalleryController extends GetxController {
  final ImagePicker picker = ImagePicker();

  /// Selected file for upload
  Rx<File?> selectedFile = Rx<File?>(null);

  /// Loading states
  RxBool isMyGalleryLoading = true.obs;
  RxBool isUsersGalleryLoading = true.obs;
  RxBool isUploading = false.obs;

  /// My gallery list
  RxList<Map<String, dynamic>> myGallery = <Map<String, dynamic>>[].obs;

  /// Other users gallery list
  RxList<Map<String, dynamic>> usersGallery = <Map<String, dynamic>>[].obs;

  @override
  void onInit() {
    super.onInit();
    loadMyGallery();
    loadUsersGallery();
  }

  /// PICK FILE FROM GALLERY (COMPRESSED IMAGE)
  Future<void> pickFile() async {

    final File? file = await ImageUtils.pickAndCompressImage(
      source: ImageSource.gallery,
      quality: 70,
      maxWidth: 1280,
      maxHeight: 1280,
    );

    if (file != null) {
      selectedFile.value = file;
    } else {
    }
  }

  /// LOAD MY GALLERY
  Future<void> loadMyGallery() async {
    try {
      isMyGalleryLoading.value = true;
      final userId = AppSession.userSno;
      if (userId == null) return;


      final data = await GalleryApi.fetchGallery(
        userId: userId,
      );

      myGallery.value = data;
    } finally {
      isMyGalleryLoading.value = false;
    }
  }

  /// LOAD OTHER USERS GALLERY
  Future<void> loadUsersGallery() async {
    try {
      isUsersGalleryLoading.value = true;
      final userId = AppSession.userSno;
      if (userId == null) return;


      final data = await GalleryApi.fetchUsersGallery(
        userId: userId,
      );

      usersGallery.value = data;
    } finally {
      isUsersGalleryLoading.value = false;
    }
  }

  /// RELOAD ALL GALLERY DATA
  Future<void> fetchGallery() async {
    await Future.wait([loadMyGallery(), loadUsersGallery()]);
  }

  /// UPLOAD FILE TO GALLERY
  Future<void> submitGallery() async {
    try {
      if (selectedFile.value == null) {
        AppSnackbar.error("Please select a file first");
        return;
      }

      isUploading.value = true;
      AppLoader.show();

      final userId = AppSession.userSno;


      final response = await GalleryApi.insertGallery(
        userId: userId!,
        file: selectedFile.value!,
      );


      AppLoader.hide();
      AppSnackbar.success("Gallery uploaded successfully");

      /// Refresh my gallery after upload
      loadMyGallery();

      /// clear selected file
      selectedFile.value = null;
    } catch (e) {
      AppLoader.hide();
      AppSnackbar.error(e.toString());
    } finally {
      isUploading.value = false;
    }
  }
}