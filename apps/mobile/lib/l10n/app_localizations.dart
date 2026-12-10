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

  /// No description provided for @khatmahAyahs.
  ///
  /// In ar, this message translates to:
  /// **'{surah}: الآيات {start}–{end}'**
  String khatmahAyahs(String surah, int start, int end);

  /// No description provided for @khatmahAyah.
  ///
  /// In ar, this message translates to:
  /// **'{surah}: الآية {ayah}'**
  String khatmahAyah(String surah, int ayah);

  /// No description provided for @khatmahAyahsAcross.
  ///
  /// In ar, this message translates to:
  /// **'من {startSurah} {startAyah} إلى {endSurah} {endAyah}'**
  String khatmahAyahsAcross(String startSurah, int startAyah, String endSurah, int endAyah);

  /// No description provided for @khatmahAyahCount.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =1{آية واحدة} =2{آيتان} few{{count} آيات} other{{count} آية}}'**
  String khatmahAyahCount(int count);

  /// No description provided for @khatmahJuzRange.
  ///
  /// In ar, this message translates to:
  /// **'الأجزاء {start}–{end}'**
  String khatmahJuzRange(int start, int end);

  /// No description provided for @khatmahShowDetails.
  ///
  /// In ar, this message translates to:
  /// **'عرض تفاصيل القراءة'**
  String get khatmahShowDetails;

  /// No description provided for @khatmahDetailsTitle.
  ///
  /// In ar, this message translates to:
  /// **'تفاصيل القراءة'**
  String get khatmahDetailsTitle;

  /// No description provided for @khatmahStartLabel.
  ///
  /// In ar, this message translates to:
  /// **'بداية القراءة'**
  String get khatmahStartLabel;

  /// No description provided for @khatmahEndLabel.
  ///
  /// In ar, this message translates to:
  /// **'نهاية القراءة'**
  String get khatmahEndLabel;

  /// No description provided for @khatmahAyahNumber.
  ///
  /// In ar, this message translates to:
  /// **'الآية {ayah}'**
  String khatmahAyahNumber(int ayah);

  /// No description provided for @khatmahRevelationMeccan.
  ///
  /// In ar, this message translates to:
  /// **'سورة مكية'**
  String get khatmahRevelationMeccan;

  /// No description provided for @khatmahRevelationMedinan.
  ///
  /// In ar, this message translates to:
  /// **'سورة مدنية'**
  String get khatmahRevelationMedinan;

  /// No description provided for @khatmahReferenceLabel.
  ///
  /// In ar, this message translates to:
  /// **'المرجع'**
  String get khatmahReferenceLabel;

  /// No description provided for @khatmahNotesLabel.
  ///
  /// In ar, this message translates to:
  /// **'ملاحظات'**
  String get khatmahNotesLabel;

  /// No description provided for @khatmahNoNotes.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد ملاحظات.'**
  String get khatmahNoNotes;

  /// No description provided for @khatmahTextSource.
  ///
  /// In ar, this message translates to:
  /// **'نص الآيات من مشروع تنزيل برخصة المشاع الإبداعي CC BY 3.0، دون أي تعديل.'**
  String get khatmahTextSource;

  /// No description provided for @khatmahTextSourceLink.
  ///
  /// In ar, this message translates to:
  /// **'زيارة موقع مشروع تنزيل tanzil.net'**
  String get khatmahTextSourceLink;

  /// No description provided for @linkOpenFailed.
  ///
  /// In ar, this message translates to:
  /// **'تعذّر فتح الرابط.'**
  String get linkOpenFailed;

  /// No description provided for @khatmahClose.
  ///
  /// In ar, this message translates to:
  /// **'إغلاق'**
  String get khatmahClose;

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

  /// No description provided for @competitionsTitle.
  ///
  /// In ar, this message translates to:
  /// **'المسابقات'**
  String get competitionsTitle;

  /// No description provided for @competitionsOpen.
  ///
  /// In ar, this message translates to:
  /// **'مسابقات المسجد'**
  String get competitionsOpen;

  /// No description provided for @competitionsOpenHint.
  ///
  /// In ar, this message translates to:
  /// **'شارك في المسابقات واطّلع على النتائج'**
  String get competitionsOpenHint;

  /// No description provided for @competitionsNone.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد مسابقات لهذا المسجد حاليًا.'**
  String get competitionsNone;

  /// No description provided for @competitionStatusScheduled.
  ///
  /// In ar, this message translates to:
  /// **'قادمة'**
  String get competitionStatusScheduled;

  /// No description provided for @competitionStatusOpen.
  ///
  /// In ar, this message translates to:
  /// **'مفتوحة الآن'**
  String get competitionStatusOpen;

  /// No description provided for @competitionStatusClosed.
  ///
  /// In ar, this message translates to:
  /// **'انتهت'**
  String get competitionStatusClosed;

  /// No description provided for @competitionStatusResults.
  ///
  /// In ar, this message translates to:
  /// **'النتائج منشورة'**
  String get competitionStatusResults;

  /// No description provided for @competitionQuestions.
  ///
  /// In ar, this message translates to:
  /// **'{count} سؤال'**
  String competitionQuestions(int count);

  /// No description provided for @competitionAttempts.
  ///
  /// In ar, this message translates to:
  /// **'المحاولات: {used} من {max}'**
  String competitionAttempts(int used, int max);

  /// No description provided for @competitionStartsIn.
  ///
  /// In ar, this message translates to:
  /// **'تبدأ بعد {duration}'**
  String competitionStartsIn(String duration);

  /// No description provided for @competitionEndsIn.
  ///
  /// In ar, this message translates to:
  /// **'تنتهي بعد {duration}'**
  String competitionEndsIn(String duration);

  /// No description provided for @durationDays.
  ///
  /// In ar, this message translates to:
  /// **'{days} يوم و{hours} ساعة'**
  String durationDays(int days, int hours);

  /// No description provided for @durationHours.
  ///
  /// In ar, this message translates to:
  /// **'{hours} ساعة و{minutes} دقيقة'**
  String durationHours(int hours, int minutes);

  /// No description provided for @durationMinutes.
  ///
  /// In ar, this message translates to:
  /// **'{minutes} دقيقة و{seconds} ثانية'**
  String durationMinutes(int minutes, int seconds);

  /// No description provided for @competitionStart.
  ///
  /// In ar, this message translates to:
  /// **'ابدأ المسابقة'**
  String get competitionStart;

  /// No description provided for @competitionContinue.
  ///
  /// In ar, this message translates to:
  /// **'تابع محاولتك'**
  String get competitionContinue;

  /// No description provided for @competitionSignIn.
  ///
  /// In ar, this message translates to:
  /// **'سجّل الدخول للمشاركة'**
  String get competitionSignIn;

  /// No description provided for @competitionNoAttemptsLeft.
  ///
  /// In ar, this message translates to:
  /// **'استخدمت جميع المحاولات المتاحة.'**
  String get competitionNoAttemptsLeft;

  /// No description provided for @competitionClosedPending.
  ///
  /// In ar, this message translates to:
  /// **'انتهت المسابقة. ستُعلن النتائج بعد مراجعتها.'**
  String get competitionClosedPending;

  /// No description provided for @competitionSubmittedPending.
  ///
  /// In ar, this message translates to:
  /// **'سُلّمت إجاباتك. تظهر الدرجة والإجابات الصحيحة بعد نشر النتائج.'**
  String get competitionSubmittedPending;

  /// No description provided for @competitionRules.
  ///
  /// In ar, this message translates to:
  /// **'تُحسب الدرجة على الخادم. الترتيب حسب الدرجة الأعلى، وعند التساوي الأسبق في التسليم.'**
  String get competitionRules;

  /// No description provided for @competitionMyResult.
  ///
  /// In ar, this message translates to:
  /// **'نتيجتك'**
  String get competitionMyResult;

  /// No description provided for @competitionRank.
  ///
  /// In ar, this message translates to:
  /// **'ترتيبك: {rank}'**
  String competitionRank(int rank);

  /// No description provided for @competitionScore.
  ///
  /// In ar, this message translates to:
  /// **'{score} من {max}'**
  String competitionScore(String score, String max);

  /// No description provided for @competitionNoSubmission.
  ///
  /// In ar, this message translates to:
  /// **'لم تسلّم أي محاولة في هذه المسابقة.'**
  String get competitionNoSubmission;

  /// No description provided for @competitionLeaderboard.
  ///
  /// In ar, this message translates to:
  /// **'لوحة الترتيب'**
  String get competitionLeaderboard;

  /// No description provided for @competitionLeaderboardEmpty.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد مشاركات مسلّمة.'**
  String get competitionLeaderboardEmpty;

  /// No description provided for @competitionParticipant.
  ///
  /// In ar, this message translates to:
  /// **'مشارك'**
  String get competitionParticipant;

  /// No description provided for @competitionReview.
  ///
  /// In ar, this message translates to:
  /// **'مراجعة الإجابات'**
  String get competitionReview;

  /// No description provided for @competitionYourAnswer.
  ///
  /// In ar, this message translates to:
  /// **'إجابتك'**
  String get competitionYourAnswer;

  /// No description provided for @competitionCorrectAnswer.
  ///
  /// In ar, this message translates to:
  /// **'الإجابة الصحيحة'**
  String get competitionCorrectAnswer;

  /// No description provided for @competitionCorrect.
  ///
  /// In ar, this message translates to:
  /// **'صحيحة'**
  String get competitionCorrect;

  /// No description provided for @competitionWrong.
  ///
  /// In ar, this message translates to:
  /// **'خاطئة'**
  String get competitionWrong;

  /// No description provided for @attemptTitle.
  ///
  /// In ar, this message translates to:
  /// **'المحاولة {number}'**
  String attemptTitle(int number);

  /// No description provided for @attemptQuestion.
  ///
  /// In ar, this message translates to:
  /// **'السؤال {number}'**
  String attemptQuestion(int number);

  /// No description provided for @attemptPoints.
  ///
  /// In ar, this message translates to:
  /// **'{points} درجة'**
  String attemptPoints(String points);

  /// No description provided for @attemptTimeLeft.
  ///
  /// In ar, this message translates to:
  /// **'الوقت المتبقي: {duration}'**
  String attemptTimeLeft(String duration);

  /// No description provided for @attemptTimeUp.
  ///
  /// In ar, this message translates to:
  /// **'انتهى وقت المسابقة.'**
  String get attemptTimeUp;

  /// No description provided for @attemptSubmit.
  ///
  /// In ar, this message translates to:
  /// **'تسليم الإجابات'**
  String get attemptSubmit;

  /// No description provided for @attemptSubmitConfirm.
  ///
  /// In ar, this message translates to:
  /// **'تسليم الإجابات نهائيًا؟ لا يمكن تعديلها بعد التسليم.'**
  String get attemptSubmitConfirm;

  /// No description provided for @attemptUnanswered.
  ///
  /// In ar, this message translates to:
  /// **'{count, plural, =0{أجبت عن كل الأسئلة.} =1{بقي سؤال واحد دون إجابة.} =2{بقي سؤالان دون إجابة.} few{بقيت {count} أسئلة دون إجابة.} other{بقي {count} سؤالًا دون إجابة.}}'**
  String attemptUnanswered(int count);

  /// No description provided for @attemptSaveFailed.
  ///
  /// In ar, this message translates to:
  /// **'تعذّر حفظ الإجابة. تحقق من الاتصال.'**
  String get attemptSaveFailed;

  /// No description provided for @attemptSubmitted.
  ///
  /// In ar, this message translates to:
  /// **'تم تسليم إجاباتك.'**
  String get attemptSubmitted;

  /// No description provided for @attemptBack.
  ///
  /// In ar, this message translates to:
  /// **'العودة إلى المسابقة'**
  String get attemptBack;

  /// No description provided for @cancel.
  ///
  /// In ar, this message translates to:
  /// **'إلغاء'**
  String get cancel;

  /// No description provided for @errorCompetitionNotOpen.
  ///
  /// In ar, this message translates to:
  /// **'المسابقة غير مفتوحة الآن.'**
  String get errorCompetitionNotOpen;

  /// No description provided for @errorAttemptLimit.
  ///
  /// In ar, this message translates to:
  /// **'استخدمت جميع المحاولات المتاحة.'**
  String get errorAttemptLimit;

  /// No description provided for @errorAttemptSubmitted.
  ///
  /// In ar, this message translates to:
  /// **'سُلّمت هذه المحاولة مسبقًا.'**
  String get errorAttemptSubmitted;

  /// No description provided for @configMissing.
  ///
  /// In ar, this message translates to:
  /// **'إعدادات التطبيق غير مكتملة: {names}'**
  String configMissing(String names);

  /// No description provided for @announcementsTitle.
  ///
  /// In ar, this message translates to:
  /// **'الإعلانات'**
  String get announcementsTitle;

  /// No description provided for @announcementsOpen.
  ///
  /// In ar, this message translates to:
  /// **'إعلانات المسجد'**
  String get announcementsOpen;

  /// No description provided for @announcementsOpenHint.
  ///
  /// In ar, this message translates to:
  /// **'الدروس والمواعيد والأخبار'**
  String get announcementsOpenHint;

  /// No description provided for @announcementsNone.
  ///
  /// In ar, this message translates to:
  /// **'لا توجد إعلانات حالية لهذا المسجد.'**
  String get announcementsNone;

  /// No description provided for @announcementTitle.
  ///
  /// In ar, this message translates to:
  /// **'إعلان'**
  String get announcementTitle;

  /// No description provided for @announcementUnavailable.
  ///
  /// In ar, this message translates to:
  /// **'لم يعد هذا الإعلان متاحًا.'**
  String get announcementUnavailable;

  /// No description provided for @notificationView.
  ///
  /// In ar, this message translates to:
  /// **'عرض'**
  String get notificationView;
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
