import 'package:blf/app/services/session_guard.dart';
import 'package:get/get.dart';

class BottomNavController extends GetxController {
  // Current selected index
  var selectedIndex = 0.obs;

  void changeIndex(int index) {
    selectedIndex.value = index;
    SessionGuard.verifyActiveAccount();
  }
}
