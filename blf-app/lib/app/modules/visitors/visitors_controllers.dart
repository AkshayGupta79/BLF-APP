import 'package:get/get.dart';
import '../../services/home_api.dart';

class VisitorsController extends GetxController {
  RxInt selectedTab = 0.obs;

  RxList<Map<String, dynamic>> visitors =
      <Map<String, dynamic>>[].obs;

  RxBool isLoading = false.obs;

  @override
  void onInit() {
    super.onInit();
    loadVisitors();
  }

 Future<void> loadVisitors() async {
  try {
    isLoading.value = true;


    final user = await HomeApi.fetchUser();

    final joinReferralId = user["referral_code"];

    if (joinReferralId == null || joinReferralId.toString().isEmpty) {
      visitors.clear();
      return;
    }

    final response =
        await HomeApi.fetchVisitors(joinReferralId: joinReferralId);


    visitors.value = response;


  } catch (e) {
    visitors.clear();
  } finally {
    isLoading.value = false;
  }
}
}