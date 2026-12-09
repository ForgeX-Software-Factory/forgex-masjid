import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_ar.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'l10n/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale) : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations)!;
  }

  static const LocalizationsDelegate<AppLocalizations> delegate = _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegate, GlobalCupertinoLocalizations.delegate,
  /// and GlobalWidgetsLocalizations.delegate.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates = <LocalizationsDelegate<dynamic>>[
    delegate,
    GlobalMaterialLocalizations.delegate,
    GlobalCupertinoLocalizations.delegate,
    GlobalWidgetsLocalizations.delegate,
  ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[Locale('ar')];

  /// No description provided for @appTitle.
  ///
  /// In ar, this message translates to:
  /// **'ForgeX مسجد'**
  String get appTitle;

  /// No description provided for @tabMosques.
  ///
  /// In ar, this message translates to:
  /// **'المساجد'**
  String get tabMosques;

  /// No description provided for @tabFollowing.
  ///
  /// In ar, this message translates to:
  /// **'متابَعة'**
  String get tabFollowing;

  /// No description provided for @tabProfile.
  ///
  /// In ar, this message translates to:
  /// **'حسابي'**
  String get tabProfile;

  /// No description provided for @searchHint.
  ///
  /// In ar, this message translates to:
  /// **'ابحث عن مسجد بالاسم'**
  String get searchHint;

  /// No description provided for @loading.
  ///
  /// In ar, this message translates to:
  /// **'جارٍ التحميل…'**
  String get loading;

  /// No description provided for @retry.
  ///
  /// In ar, this message translates to:
  /// **'إعادة المحاولة'**
  String get retry;

  /// No description provided for @loadMore.
  ///
  /// In ar, this message translates to:
  /// **'عرض المزيد'**
  String get loadMore;

  /// No description provided for @noMosques.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد مساجد مطابقة.'**
  String get noMosques;

  /// No description provided for @noFollowed.
  ///
  /// In ar, this message translates to:
  /// **'لم تتابع أي مسجد بعد.'**
  String get noFollowed;

  /// No description provided for @noFollowedHint.
  ///
  /// In ar, this message translates to:
  /// **'ابحث عن مسجدك من تبويب المساجد ثم اضغط «متابعة».'**
  String get noFollowedHint;

  /// No description provided for @signInToFollow.
  ///
  /// In ar, this message translates to:
  /// **'سجّل الدخول لمتابعة المساجد.'**
  String get signInToFollow;

  /// No description provided for @follow.
  ///
  /// In ar, this message translates to:
  /// **'متابعة'**
  String get follow;

  /// No description provided for @following.
  ///
  /// In ar, this message translates to:
  /// **'تتابعه'**
  String get following;

  /// No description provided for @unfollow.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء المتابعة'**
  String get unfollow;

  /// No description provided for @address.
  ///
  /// In ar, this message translates to:
  /// **'العنوان'**
  String get address;

  /// No description provided for @phone.
  ///
  /// In ar, this message translates to:
  /// **'هاتف التواصل'**
  String get phone;

  /// No description provided for @timezone.
  ///
  /// In ar, this message translates to:
  /// **'المنطقة الزمنية'**
  String get timezone;

  /// No description provided for @shareLink.
  ///
  /// In ar, this message translates to:
  /// **'رابط المسجد'**
  String get shareLink;

  /// No description provided for @copied.
  ///
  /// In ar, this message translates to:
  /// **'تم النسخ'**
  String get copied;

  /// No description provided for @copy.
  ///
  /// In ar, this message translates to:
  /// **'نسخ'**
  String get copy;

  /// No description provided for @signIn.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الدخول'**
  String get signIn;

  /// No description provided for @signUp.
  ///
  /// In ar, this message translates to:
  /// **'إنشاء حساب'**
  String get signUp;

  /// No description provided for @email.
  ///
  /// In ar, this message translates to:
  /// **'البريد الإلكتروني'**
  String get email;

  /// No description provided for @password.
  ///
  /// In ar, this message translates to:
  /// **'كلمة المرور'**
  String get password;

  /// No description provided for @passwordTooShort.
  ///
  /// In ar, this message translates to:
  /// **'كلمة المرور قصيرة جدًا'**
  String get passwordTooShort;

  /// No description provided for @fieldRequired.
  ///
  /// In ar, this message translates to:
  /// **'هذا الحقل مطلوب'**
  String get fieldRequired;

  /// No description provided for @haveAccount.
  ///
  /// In ar, this message translates to:
  /// **'لديك حساب؟ سجّل الدخول'**
  String get haveAccount;

  /// No description provided for @noAccount.
  ///
  /// In ar, this message translates to:
  /// **'ليس لديك حساب؟ أنشئ حسابًا'**
  String get noAccount;

  /// No description provided for @signInFailed.
  ///
  /// In ar, this message translates to:
  /// **'تعذّر تسجيل الدخول. تحقق من البيانات وحاول مجددًا.'**
  String get signInFailed;

  /// No description provided for @signUpFailed.
  ///
  /// In ar, this message translates to:
  /// **'تعذّر إنشاء الحساب. حاول مجددًا.'**
  String get signUpFailed;

  /// No description provided for @confirmEmail.
  ///
  /// In ar, this message translates to:
  /// **'أرسلنا رسالة تأكيد إلى بريدك. أكّد الحساب ثم سجّل الدخول.'**
  String get confirmEmail;

  /// No description provided for @signOut.
  ///
  /// In ar, this message translates to:
  /// **'تسجيل الخروج'**
  String get signOut;

  /// No description provided for @accountId.
  ///
  /// In ar, this message translates to:
  /// **'رقم حسابك'**
  String get accountId;

  /// No description provided for @accountIdHint.
  ///
  /// In ar, this message translates to:
  /// **'إن كنت من طاقم مسجد، شارك هذا الرقم مع مدير المسجد ليضيفك.'**
  String get accountIdHint;

  /// No description provided for @errorNetwork.
  ///
  /// In ar, this message translates to:
  /// **'تعذّر الاتصال بالخادم. تحقق من الاتصال وحاول مجددًا.'**
  String get errorNetwork;

  /// No description provided for @errorNotFound.
  ///
  /// In ar, this message translates to:
  /// **'المسجد غير موجود أو غير متاح.'**
  String get errorNotFound;

  /// No description provided for @errorUnauthenticated.
  ///
  /// In ar, this message translates to:
  /// **'انتهت الجلسة. يرجى تسجيل الدخول مجددًا.'**
  String get errorUnauthenticated;

  /// No description provided for @errorForbidden.
  ///
  /// In ar, this message translates to:
  /// **'ليست لديك صلاحية لهذا الإجراء.'**
  String get errorForbidden;

  /// No description provided for @errorRateLimited.
  ///
  /// In ar, this message translates to:
  /// **'طلبات كثيرة. انتظر قليلًا ثم حاول مجددًا.'**
  String get errorRateLimited;

  /// No description provided for @errorGeneric.
  ///
  /// In ar, this message translates to:
  /// **'حدث خطأ غير متوقع.'**
  String get errorGeneric;

  /// No description provided for @khatmahTitle.
  ///
  /// In ar, this message translates to:
  /// **'ختمة رمضان'**
  String get khatmahTitle;

  /// No description provided for @khatmahOpen.
  ///
  /// In ar, this message translates to:
  /// **'جدول ختمة رمضان'**
  String get khatmahOpen;

  /// No description provided for @khatmahOpenHint.
  ///
  /// In ar, this message translates to:
  /// **'أجزاء القراءة اليومية في المسجد'**
  String get khatmahOpenHint;

  /// No description provided for @khatmahNoSeasons.
  ///
  /// In ar, this message translates to:
  /// **'لا يوجد جدول ختمة منشور لهذا المسجد بعد.'**
  String get khatmahNoSeasons;

  /// No description provided for @khatmahNoPlan.
  ///
  /// In ar, this message translates to:
  /// **'لم تُنشر خطة الختمة لهذا الموسم بعد.'**
  String get khatmahNoPlan;

  /// No description provided for @khatmahSeason.
  ///
  /// In ar, this message translates to:
  /// **'الموسم'**
  String get khatmahSeason;

  /// No description provided for @khatmahArchived.
  ///
  /// In ar, this message translates to:
  /// **'موسم سابق محفوظ للاطلاع فقط.'**
  String get khatmahArchived;

  /// No description provided for @khatmahToday.
  ///
  /// In ar, this message translates to:
  /// **'قراءة اليوم'**
  String get khatmahToday;

  /// No description provided for @khatmahTodayBadge.
  ///
  /// In ar, this message translates to:
  /// **'اليوم'**
  String get khatmahTodayBadge;

  /// No description provided for @khatmahNothingToday.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد قراءة مجدولة لهذا اليوم.'**
  String get khatmahNothingToday;

  /// No description provided for @khatmahOutsideSeason.
  ///
  /// In ar, this message translates to:
  /// **'اليوم ({date}) خارج أيام هذا الموسم.'**
  String khatmahOutsideSeason(String date);

  /// No description provided for @khatmahDay.
  ///
  /// In ar, this message translates to:
  /// **'اليوم {day}'**
  String khatmahDay(int day);

  /// No description provided for @khatmahDays.
  ///
  /// In ar, this message translates to:
  /// **'{count} يومًا'**
  String khatmahDays(int count);

  /// No description provided for @khatmahJuz.
  ///
  /// In ar, this message translates to:
  /// **'الجزء {juz}'**
  String khatmahJuz(int juz);

  /// No description provided for @khatmahJuzRange.
  ///
  /// In ar, this message translates to:
  /// **'الأجزاء {start}–{end}'**
  String khatmahJuzRange(int start, int end);

  /// No description provided for @prayerFajr.
  ///
  /// In ar, this message translates to:
  /// **'الفجر'**
  String get prayerFajr;

  /// No description provided for @prayerDhuhr.
  ///
  /// In ar, this message translates to:
  /// **'الظهر'**
  String get prayerDhuhr;

  /// No description provided for @prayerAsr.
  ///
  /// In ar, this message translates to:
  /// **'العصر'**
  String get prayerAsr;

  /// No description provided for @prayerMaghrib.
  ///
  /// In ar, this message translates to:
  /// **'المغرب'**
  String get prayerMaghrib;

  /// No description provided for @prayerIsha.
  ///
  /// In ar, this message translates to:
  /// **'العشاء'**
  String get prayerIsha;

  /// No description provided for @prayerOther.
  ///
  /// In ar, this message translates to:
  /// **'أخرى'**
  String get prayerOther;

  /// No description provided for @configMissing.
  ///
  /// In ar, this message translates to:
  /// **'إعدادات التطبيق غير مكتملة: {names}'**
  String configMissing(String names);
}

class _AppLocalizationsDelegate extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) => <String>['ar'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {
  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'ar':
      return AppLocalizationsAr();
  }

  throw FlutterError(
    'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
    'an issue with the localizations generation tool. Please file an issue '
    'on GitHub with a reproducible sample app and the gen-l10n configuration '
    'that was used.',
  );
}
