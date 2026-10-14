/// Error raised for any failed API call. [code] carries the API's
/// `data.code` (e.g. `email_unverified`, `nursery_disabled`, `forbidden`).
class ApiException implements Exception {
  ApiException(this.message, {this.statusCode, this.code, this.errors = const {}});

  final String message;
  final int? statusCode;
  final String? code;
  final Map<String, List<String>> errors;

  bool get isUnauthenticated => statusCode == 401;
  bool get isValidation => statusCode == 422;
  bool get isNetwork => statusCode == null;

  /// Whether the account itself is blocked (not just this request).
  bool get isAccessBlocked => const {
    'email_unverified',
    'nursery_missing',
    'nursery_disabled',
    'subscription_required',
    'subscription_locked',
    'role_not_allowed',
  }.contains(code);

  /// First validation message for a field, if any.
  String? fieldError(String field) {
    final list = errors[field];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  @override
  String toString() => message;
}
