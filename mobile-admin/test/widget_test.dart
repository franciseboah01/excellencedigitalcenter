import 'package:edc_admin/main.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('default admin base URL points to Alwaysdata admin panel', () {
    expect(kAdminBaseUrl, 'https://excellencedc.alwaysdata.net/admin');
  });
}
