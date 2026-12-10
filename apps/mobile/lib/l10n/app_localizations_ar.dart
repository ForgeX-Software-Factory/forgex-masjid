// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Arabic (`ar`).
class AppLocalizationsAr extends AppLocalizations {
  AppLocalizationsAr([String locale = 'ar']) : super(locale);

  @override
  String get appTitle => 'ForgeX مسجد';

  @override
  String get tabMosques => 'المساجد';

  @override
  String get tabFollowing => 'متابَعة';

  @override
  String get tabProfile => 'حسابي';

  @override
  String get searchHint => 'ابحث عن مسجد بالاسم';

  @override
  String get loading => 'جارٍ التحميل…';

  @override
  String get retry => 'إعادة المحاولة';

  @override
  String get loadMore => 'عرض المزيد';

  @override
  String get noMosques => 'لا توجد مساجد مطابقة.';

  @override
  String get noFollowed => 'لم تتابع أي مسجد بعد.';

  @override
  String get noFollowedHint => 'ابحث عن مسجدك من تبويب المساجد ثم اضغط «متابعة».';

  @override
  String get signInToFollow => 'سجّل الدخول لمتابعة المساجد.';

  @override
  String get follow => 'متابعة';

  @override
  String get following => 'تتابعه';

  @override
  String get unfollow => 'إلغاء المتابعة';

  @override
  String get address => 'العنوان';

  @override
  String get phone => 'هاتف التواصل';

  @override
  String get timezone => 'المنطقة الزمنية';

  @override
  String get shareLink => 'رابط المسجد';

  @override
  String get copied => 'تم النسخ';

  @override
  String get copy => 'نسخ';

  @override
  String get signIn => 'تسجيل الدخول';

  @override
  String get signUp => 'إنشاء حساب';

  @override
  String get email => 'البريد الإلكتروني';

  @override
  String get password => 'كلمة المرور';

  @override
  String get passwordTooShort => 'كلمة المرور قصيرة جدًا';

  @override
  String get fieldRequired => 'هذا الحقل مطلوب';

  @override
  String get haveAccount => 'لديك حساب؟ سجّل الدخول';

  @override
  String get noAccount => 'ليس لديك حساب؟ أنشئ حسابًا';

  @override
  String get signInFailed => 'تعذّر تسجيل الدخول. تحقق من البيانات وحاول مجددًا.';

  @override
  String get signUpFailed => 'تعذّر إنشاء الحساب. حاول مجددًا.';

  @override
  String get confirmEmail => 'أرسلنا رسالة تأكيد إلى بريدك. أكّد الحساب ثم سجّل الدخول.';

  @override
  String get signOut => 'تسجيل الخروج';

  @override
  String get accountId => 'رقم حسابك';

  @override
  String get accountIdHint => 'إن كنت من طاقم مسجد، شارك هذا الرقم مع مدير المسجد ليضيفك.';

  @override
  String get errorNetwork => 'تعذّر الاتصال بالخادم. تحقق من الاتصال وحاول مجددًا.';

  @override
  String get errorNotFound => 'المسجد غير موجود أو غير متاح.';

  @override
  String get errorUnauthenticated => 'انتهت الجلسة. يرجى تسجيل الدخول مجددًا.';

  @override
  String get errorForbidden => 'ليست لديك صلاحية لهذا الإجراء.';

  @override
  String get errorRateLimited => 'طلبات كثيرة. انتظر قليلًا ثم حاول مجددًا.';

  @override
  String get errorGeneric => 'حدث خطأ غير متوقع.';

  @override
  String get khatmahTitle => 'ختمة رمضان';

  @override
  String get khatmahOpen => 'جدول ختمة رمضان';

  @override
  String get khatmahOpenHint => 'أجزاء القراءة اليومية في المسجد';

  @override
  String get khatmahNoSeasons => 'لا يوجد جدول ختمة منشور لهذا المسجد بعد.';

  @override
  String get khatmahNoPlan => 'لم تُنشر خطة الختمة لهذا الموسم بعد.';

  @override
  String get khatmahSeason => 'الموسم';

  @override
  String get khatmahArchived => 'موسم سابق محفوظ للاطلاع فقط.';

  @override
  String get khatmahToday => 'قراءة اليوم';

  @override
  String get khatmahTodayBadge => 'اليوم';

  @override
  String get khatmahNothingToday => 'لا توجد قراءة مجدولة لهذا اليوم.';

  @override
  String khatmahOutsideSeason(String date) {
    return 'اليوم ($date) خارج أيام هذا الموسم.';
  }

  @override
  String khatmahDay(int day) {
    return 'اليوم $day';
  }

  @override
  String khatmahDays(int count) {
    return '$count يومًا';
  }

  @override
  String khatmahJuz(int juz) {
    return 'الجزء $juz';
  }

  @override
  String khatmahAyahs(String surah, int start, int end) {
    return '$surah: الآيات $start–$end';
  }

  @override
  String khatmahAyah(String surah, int ayah) {
    return '$surah: الآية $ayah';
  }

  @override
  String khatmahAyahsAcross(String startSurah, int startAyah, String endSurah, int endAyah) {
    return 'من $startSurah $startAyah إلى $endSurah $endAyah';
  }

  @override
  String khatmahAyahCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count آية',
      few: '$count آيات',
      two: 'آيتان',
      one: 'آية واحدة',
    );
    return '$_temp0';
  }

  @override
  String khatmahJuzRange(int start, int end) {
    return 'الأجزاء $start–$end';
  }

  @override
  String get khatmahShowDetails => 'عرض تفاصيل القراءة';

  @override
  String get khatmahDetailsTitle => 'تفاصيل القراءة';

  @override
  String get khatmahStartLabel => 'بداية القراءة';

  @override
  String get khatmahEndLabel => 'نهاية القراءة';

  @override
  String khatmahAyahNumber(int ayah) {
    return 'الآية $ayah';
  }

  @override
  String get khatmahRevelationMeccan => 'سورة مكية';

  @override
  String get khatmahRevelationMedinan => 'سورة مدنية';

  @override
  String get khatmahReferenceLabel => 'المرجع';

  @override
  String get khatmahNotesLabel => 'ملاحظات';

  @override
  String get khatmahNoNotes => 'لا توجد ملاحظات.';

  @override
  String get khatmahTextSource => 'نص الآيات من مشروع تنزيل برخصة المشاع الإبداعي CC BY 3.0، دون أي تعديل.';

  @override
  String get khatmahTextSourceLink => 'زيارة موقع مشروع تنزيل tanzil.net';

  @override
  String get linkOpenFailed => 'تعذّر فتح الرابط.';

  @override
  String get khatmahClose => 'إغلاق';

  @override
  String get prayerFajr => 'الفجر';

  @override
  String get prayerDhuhr => 'الظهر';

  @override
  String get prayerAsr => 'العصر';

  @override
  String get prayerMaghrib => 'المغرب';

  @override
  String get prayerIsha => 'العشاء';

  @override
  String get prayerOther => 'أخرى';

  @override
  String get competitionsTitle => 'المسابقات';

  @override
  String get competitionsOpen => 'مسابقات المسجد';

  @override
  String get competitionsOpenHint => 'شارك في المسابقات واطّلع على النتائج';

  @override
  String get competitionsNone => 'لا توجد مسابقات لهذا المسجد حاليًا.';

  @override
  String get competitionStatusScheduled => 'قادمة';

  @override
  String get competitionStatusOpen => 'مفتوحة الآن';

  @override
  String get competitionStatusClosed => 'انتهت';

  @override
  String get competitionStatusResults => 'النتائج منشورة';

  @override
  String competitionQuestions(int count) {
    return '$count سؤال';
  }

  @override
  String competitionAttempts(int used, int max) {
    return 'المحاولات: $used من $max';
  }

  @override
  String competitionStartsIn(String duration) {
    return 'تبدأ بعد $duration';
  }

  @override
  String competitionEndsIn(String duration) {
    return 'تنتهي بعد $duration';
  }

  @override
  String durationDays(int days, int hours) {
    return '$days يوم و$hours ساعة';
  }

  @override
  String durationHours(int hours, int minutes) {
    return '$hours ساعة و$minutes دقيقة';
  }

  @override
  String durationMinutes(int minutes, int seconds) {
    return '$minutes دقيقة و$seconds ثانية';
  }

  @override
  String get competitionStart => 'ابدأ المسابقة';

  @override
  String get competitionContinue => 'تابع محاولتك';

  @override
  String get competitionSignIn => 'سجّل الدخول للمشاركة';

  @override
  String get competitionNoAttemptsLeft => 'استخدمت جميع المحاولات المتاحة.';

  @override
  String get competitionClosedPending => 'انتهت المسابقة. ستُعلن النتائج بعد مراجعتها.';

  @override
  String get competitionSubmittedPending => 'سُلّمت إجاباتك. تظهر الدرجة والإجابات الصحيحة بعد نشر النتائج.';

  @override
  String get competitionRules => 'تُحسب الدرجة على الخادم. الترتيب حسب الدرجة الأعلى، وعند التساوي الأسبق في التسليم.';

  @override
  String get competitionMyResult => 'نتيجتك';

  @override
  String competitionRank(int rank) {
    return 'ترتيبك: $rank';
  }

  @override
  String competitionScore(String score, String max) {
    return '$score من $max';
  }

  @override
  String get competitionNoSubmission => 'لم تسلّم أي محاولة في هذه المسابقة.';

  @override
  String get competitionLeaderboard => 'لوحة الترتيب';

  @override
  String get competitionLeaderboardEmpty => 'لا توجد مشاركات مسلّمة.';

  @override
  String get competitionParticipant => 'مشارك';

  @override
  String get competitionReview => 'مراجعة الإجابات';

  @override
  String get competitionYourAnswer => 'إجابتك';

  @override
  String get competitionCorrectAnswer => 'الإجابة الصحيحة';

  @override
  String get competitionCorrect => 'صحيحة';

  @override
  String get competitionWrong => 'خاطئة';

  @override
  String attemptTitle(int number) {
    return 'المحاولة $number';
  }

  @override
  String attemptQuestion(int number) {
    return 'السؤال $number';
  }

  @override
  String attemptPoints(String points) {
    return '$points درجة';
  }

  @override
  String attemptTimeLeft(String duration) {
    return 'الوقت المتبقي: $duration';
  }

  @override
  String get attemptTimeUp => 'انتهى وقت المسابقة.';

  @override
  String get attemptSubmit => 'تسليم الإجابات';

  @override
  String get attemptSubmitConfirm => 'تسليم الإجابات نهائيًا؟ لا يمكن تعديلها بعد التسليم.';

  @override
  String attemptUnanswered(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'بقي $count سؤالًا دون إجابة.',
      few: 'بقيت $count أسئلة دون إجابة.',
      two: 'بقي سؤالان دون إجابة.',
      one: 'بقي سؤال واحد دون إجابة.',
      zero: 'أجبت عن كل الأسئلة.',
    );
    return '$_temp0';
  }

  @override
  String get attemptSaveFailed => 'تعذّر حفظ الإجابة. تحقق من الاتصال.';

  @override
  String get attemptSubmitted => 'تم تسليم إجاباتك.';

  @override
  String get attemptBack => 'العودة إلى المسابقة';

  @override
  String get cancel => 'إلغاء';

  @override
  String get errorCompetitionNotOpen => 'المسابقة غير مفتوحة الآن.';

  @override
  String get errorAttemptLimit => 'استخدمت جميع المحاولات المتاحة.';

  @override
  String get errorAttemptSubmitted => 'سُلّمت هذه المحاولة مسبقًا.';

  @override
  String configMissing(String names) {
    return 'إعدادات التطبيق غير مكتملة: $names';
  }

  @override
  String get announcementsTitle => 'الإعلانات';

  @override
  String get announcementsOpen => 'إعلانات المسجد';

  @override
  String get announcementsOpenHint => 'الدروس والمواعيد والأخبار';

  @override
  String get announcementsNone => 'لا توجد إعلانات حالية لهذا المسجد.';

  @override
  String get announcementTitle => 'إعلان';

  @override
  String get announcementUnavailable => 'لم يعد هذا الإعلان متاحًا.';

  @override
  String get notificationView => 'عرض';
}
