<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use App\Models\NotificationTemplateLang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds Kakbima's default CRM and insurance-distribution notifications.
 *
 * Regional locales inherit their base-language copy unless a locale-specific
 * override is supplied. Existing records are updated so wording changes are
 * reflected when this seeder is run again.
 */
class NotificationTemplateSeeder extends Seeder
{
    /**
     * Supported application locales mapped to their base language.
     *
     * @var array<string, string>
     */
    private const array LOCALE_BASES = [
        'af-za' => 'af',
        'am-et' => 'am',
        'ar' => 'ar', 'ar-ae' => 'ar', 'ar-dz' => 'ar', 'ar-eg' => 'ar',
        'ar-lb' => 'ar', 'ar-ma' => 'ar', 'ar-qa' => 'ar', 'ar-sa' => 'ar',
        'bn' => 'bn', 'bn-bd' => 'bn', 'bn-in' => 'bn',
        'da' => 'da',
        'de' => 'de', 'de-at' => 'de', 'de-ch' => 'de', 'de-de' => 'de', 'de-lu' => 'de',
        'en' => 'en', 'en-ca' => 'en', 'en-gb' => 'en', 'en-gh' => 'en',
        'en-ke' => 'en', 'en-ng' => 'en', 'en-ug' => 'en', 'en-us' => 'en',
        'en-za' => 'en', 'en-zm' => 'en', 'en-zw' => 'en',
        'es' => 'es', 'es-ar' => 'es', 'es-cl' => 'es', 'es-co' => 'es',
        'es-es' => 'es', 'es-mx' => 'es', 'es-pe' => 'es', 'es-us' => 'es',
        'fr' => 'fr', 'fr-be' => 'fr', 'fr-ca' => 'fr', 'fr-ch' => 'fr',
        'fr-fr' => 'fr', 'fr-lu' => 'fr',
        'ga-ie' => 'ga',
        'ha' => 'ha', 'ha-gh' => 'ha', 'ha-ne' => 'ha', 'ha-ng' => 'ha',
        'he-il' => 'he',
        'hi-in' => 'hi',
        'it' => 'it', 'it-it' => 'it',
        'ja-jp' => 'ja',
        'ko-kr' => 'ko',
        'pl-pl' => 'pl',
        'pt' => 'pt', 'pt-br' => 'pt', 'pt-mz' => 'pt', 'pt-pt' => 'pt',
        'ru' => 'ru', 'ru-kz' => 'ru', 'ru-ru' => 'ru', 'ru-ua' => 'ru',
        'sn-zw' => 'sn',
        'so-so' => 'so',
        'sw' => 'sw', 'sw-ke' => 'sw', 'sw-tz' => 'sw',
        'tr-tr' => 'tr',
        'xh-za' => 'xh',
        'yo-ng' => 'yo',
        'zh-cn' => 'zh', 'zh-tw' => 'zh',
        'zu-za' => 'zu',
    ];

    /**
     * Translation values are keyed by base language, then template key.
     * Placeholders are intentionally consistent across every translation.
     *
     * @var array<string, array<string, array{title: string, content: string}>>
     */
    private const array TRANSLATIONS = [
        'en' => [
            'lead' => ['title' => 'New lead received', 'content' => 'A new lead, {lead_name}, has been received. Follow up to understand their insurance needs and explore suitable solutions. - {organization_name}'],
            'opportunity' => ['title' => 'New sales opportunity', 'content' => 'A new sales opportunity, {opportunity_name}, worth {amount}, has been recorded for {account_name}. Expected close date: {close_date}. Review and follow up. - {organization_name}'],
            'account' => ['title' => 'Account created successfully', 'content' => 'The account for {account_name} has been created successfully. You can now manage the customer relationship and related insurance activities in Kakbima. - {organization_name}'],
            'quote' => ['title' => 'New insurance quote created', 'content' => 'Insurance quote #{quote_number} has been created for {account_name}. Total amount: {total_amount}. Valid until {valid_until}. Follow up with the customer. - {organization_name}'],
            'case' => ['title' => 'New customer case received', 'content' => 'A new customer case has been received: {case_subject}. Review the details and follow up with the customer. - {organization_name}'],
            'meeting' => ['title' => 'New meeting scheduled', 'content' => '{meeting_subject} is scheduled for {meeting_date} at {meeting_time}. Attendees: {attendee_count}. Review the details and prepare for the meeting. - {organization_name}'],
        ],
        'af' => [
            'lead' => ['title' => 'Nuwe potensiële kliënt ontvang', 'content' => '’n Nuwe potensiële kliënt, {lead_name}, is ontvang. Volg op om hul versekeringsbehoeftes te verstaan en geskikte oplossings te bespreek. - {organization_name}'],
            'opportunity' => ['title' => 'Nuwe verkoopsgeleentheid', 'content' => '’n Nuwe verkoopsgeleentheid, {opportunity_name}, ter waarde van {amount}, is vir {account_name} aangeteken. Verwagte sluitingsdatum: {close_date}. Hersien en volg op. - {organization_name}'],
            'account' => ['title' => 'Rekening suksesvol geskep', 'content' => 'Die rekening vir {account_name} is suksesvol geskep. Jy kan nou die kliëntverhouding en verwante versekeringsaktiwiteite in Kakbima bestuur. - {organization_name}'],
            'quote' => ['title' => 'Nuwe versekeringskwotasie geskep', 'content' => 'Versekeringskwotasie #{quote_number} is vir {account_name} geskep. Totale bedrag: {total_amount}. Geldig tot {valid_until}. Volg op met die kliënt. - {organization_name}'],
            'case' => ['title' => 'Nuwe kliëntsaak ontvang', 'content' => '’n Nuwe kliëntsaak is ontvang: {case_subject}. Hersien die besonderhede en volg op met die kliënt. - {organization_name}'],
            'meeting' => ['title' => 'Nuwe vergadering geskeduleer', 'content' => '{meeting_subject} is geskeduleer vir {meeting_date} om {meeting_time}. Deelnemers: {attendee_count}. Hersien die besonderhede en berei voor. - {organization_name}'],
        ],
        'am' => [
            'lead' => ['title' => 'አዲስ ደንበኛ ተቀብሏል', 'content' => 'አዲስ ደንበኛ {lead_name} ተመዝግቧል። የመድን ፍላጎቶቻቸውን ለመረዳት እና ተስማሚ መፍትሄዎችን ለመወያየት ክትትል ያድርጉ። - {organization_name}'],
            'opportunity' => ['title' => 'አዲስ የሽያጭ ዕድል', 'content' => 'ለ{account_name} የ{amount} ዋጋ ያለው {opportunity_name} አዲስ የሽያጭ ዕድል ተመዝግቧል። የሚጠበቀው የመዝጊያ ቀን፦ {close_date}። ይገምግሙና ክትትል ያድርጉ። - {organization_name}'],
            'account' => ['title' => 'መለያው በተሳካ ሁኔታ ተፈጥሯል', 'content' => 'የ{account_name} መለያ በተሳካ ሁኔታ ተፈጥሯል። አሁን በKakbima ውስጥ የደንበኛ ግንኙነትን እና ተያያዥ የመድን ሥራዎችን ማስተዳደር ይችላሉ። - {organization_name}'],
            'quote' => ['title' => 'አዲስ የመድን ዋጋ ጥያቄ ተፈጥሯል', 'content' => 'የመድን ዋጋ ጥያቄ #{quote_number} ለ{account_name} ተፈጥሯል። ጠቅላላ መጠን፦ {total_amount}። እስከ {valid_until} ድረስ የሚሰራ ነው። ከደንበኛው ጋር ክትትል ያድርጉ። - {organization_name}'],
            'case' => ['title' => 'አዲስ የደንበኛ ጉዳይ ተቀብሏል', 'content' => 'አዲስ የደንበኛ ጉዳይ ተቀብሏል፦ {case_subject}። ዝርዝሩን ይገምግሙና ከደንበኛው ጋር ክትትል ያድርጉ። - {organization_name}'],
            'meeting' => ['title' => 'አዲስ ስብሰባ ተይዟል', 'content' => '{meeting_subject} በ{meeting_date} በ{meeting_time} ተይዟል። ተሳታፊዎች፦ {attendee_count}። ዝርዝሩን ይገምግሙና ይዘጋጁ። - {organization_name}'],
        ],
        'ar' => [
            'lead' => ['title' => 'تم استلام عميل محتمل جديد', 'content' => 'تم استلام عميل محتمل جديد، {lead_name}. تابع معه لفهم احتياجاته التأمينية ومناقشة الحلول المناسبة. - {organization_name}'],
            'opportunity' => ['title' => 'فرصة مبيعات جديدة', 'content' => 'تم تسجيل فرصة المبيعات {opportunity_name} بقيمة {amount} لصالح {account_name}. تاريخ الإغلاق المتوقع: {close_date}. يُرجى المراجعة والمتابعة. - {organization_name}'],
            'account' => ['title' => 'تم إنشاء الحساب بنجاح', 'content' => 'تم إنشاء حساب {account_name} بنجاح. يمكنك الآن إدارة علاقة العميل والأنشطة التأمينية المرتبطة به في Kakbima. - {organization_name}'],
            'quote' => ['title' => 'تم إنشاء عرض تأمين جديد', 'content' => 'تم إنشاء عرض التأمين رقم #{quote_number} لصالح {account_name}. المبلغ الإجمالي: {total_amount}. صالح حتى {valid_until}. يُرجى المتابعة مع العميل. - {organization_name}'],
            'case' => ['title' => 'تم استلام طلب جديد من عميل', 'content' => 'تم استلام طلب جديد من العميل: {case_subject}. راجع التفاصيل وتابع مع العميل. - {organization_name}'],
            'meeting' => ['title' => 'تم تحديد اجتماع جديد', 'content' => 'تم تحديد موعد {meeting_subject} في {meeting_date} الساعة {meeting_time}. عدد المشاركين: {attendee_count}. راجع التفاصيل واستعد للاجتماع. - {organization_name}'],
        ],
        'bn' => [
            'lead' => ['title' => 'নতুন সম্ভাব্য গ্রাহক পাওয়া গেছে', 'content' => 'নতুন সম্ভাব্য গ্রাহক {lead_name} পাওয়া গেছে। তাঁর বীমার প্রয়োজন বুঝতে এবং উপযুক্ত সমাধান নিয়ে আলোচনা করতে যোগাযোগ করুন। - {organization_name}'],
            'opportunity' => ['title' => 'নতুন বিক্রয় সুযোগ', 'content' => '{account_name}-এর জন্য {amount} মূল্যের নতুন বিক্রয় সুযোগ {opportunity_name} নথিভুক্ত হয়েছে। সম্ভাব্য সমাপ্তির তারিখ: {close_date}। পর্যালোচনা করে যোগাযোগ করুন। - {organization_name}'],
            'account' => ['title' => 'অ্যাকাউন্ট সফলভাবে তৈরি হয়েছে', 'content' => '{account_name}-এর অ্যাকাউন্ট সফলভাবে তৈরি হয়েছে। এখন Kakbima-তে গ্রাহক সম্পর্ক ও সংশ্লিষ্ট বীমা কার্যক্রম পরিচালনা করতে পারবেন। - {organization_name}'],
            'quote' => ['title' => 'নতুন বীমা কোট তৈরি হয়েছে', 'content' => '{account_name}-এর জন্য বীমা কোট #{quote_number} তৈরি হয়েছে। মোট পরিমাণ: {total_amount}। মেয়াদ শেষ হবে {valid_until}। গ্রাহকের সঙ্গে যোগাযোগ করুন। - {organization_name}'],
            'case' => ['title' => 'নতুন গ্রাহক কেস পাওয়া গেছে', 'content' => 'নতুন গ্রাহক কেস পাওয়া গেছে: {case_subject}। বিবরণ পর্যালোচনা করে গ্রাহকের সঙ্গে যোগাযোগ করুন। - {organization_name}'],
            'meeting' => ['title' => 'নতুন মিটিং নির্ধারিত হয়েছে', 'content' => '{meeting_subject} মিটিংটি {meeting_date} তারিখে {meeting_time}-এ নির্ধারিত হয়েছে। অংশগ্রহণকারী: {attendee_count}। বিবরণ দেখে প্রস্তুতি নিন। - {organization_name}'],
        ],
        'da' => [
            'lead' => ['title' => 'Nyt kundeemne modtaget', 'content' => 'Et nyt kundeemne, {lead_name}, er modtaget. Følg op for at forstå vedkommendes forsikringsbehov og drøfte relevante løsninger. - {organization_name}'],
            'opportunity' => ['title' => 'Ny salgsmulighed', 'content' => 'Salgsmuligheden {opportunity_name} til en værdi af {amount} er registreret for {account_name}. Forventet afslutningsdato: {close_date}. Gennemgå og følg op. - {organization_name}'],
            'account' => ['title' => 'Konto oprettet', 'content' => 'Kontoen for {account_name} er oprettet. Du kan nu administrere kunderelationen og tilhørende forsikringsaktiviteter i Kakbima. - {organization_name}'],
            'quote' => ['title' => 'Nyt forsikringstilbud oprettet', 'content' => 'Forsikringstilbud #{quote_number} er oprettet for {account_name}. Samlet beløb: {total_amount}. Gyldigt til {valid_until}. Følg op med kunden. - {organization_name}'],
            'case' => ['title' => 'Ny kundesag modtaget', 'content' => 'En ny kundesag er modtaget: {case_subject}. Gennemgå oplysningerne, og følg op med kunden. - {organization_name}'],
            'meeting' => ['title' => 'Nyt møde planlagt', 'content' => '{meeting_subject} er planlagt til {meeting_date} kl. {meeting_time}. Deltagere: {attendee_count}. Gennemgå oplysningerne, og forbered mødet. - {organization_name}'],
        ],
        'de' => [
            'lead' => ['title' => 'Neuer Lead eingegangen', 'content' => 'Ein neuer Lead, {lead_name}, ist eingegangen. Nehmen Sie Kontakt auf, um den Versicherungsbedarf zu verstehen und passende Lösungen zu besprechen. - {organization_name}'],
            'opportunity' => ['title' => 'Neue Vertriebschance', 'content' => 'Die Vertriebschance {opportunity_name} im Wert von {amount} wurde für {account_name} erfasst. Voraussichtlicher Abschlusstermin: {close_date}. Bitte prüfen und nachfassen. - {organization_name}'],
            'account' => ['title' => 'Konto erfolgreich erstellt', 'content' => 'Das Konto für {account_name} wurde erfolgreich erstellt. Sie können nun die Kundenbeziehung und zugehörige Versicherungsaktivitäten in Kakbima verwalten. - {organization_name}'],
            'quote' => ['title' => 'Neues Versicherungsangebot erstellt', 'content' => 'Das Versicherungsangebot Nr. #{quote_number} wurde für {account_name} erstellt. Gesamtbetrag: {total_amount}. Gültig bis {valid_until}. Bitte beim Kunden nachfassen. - {organization_name}'],
            'case' => ['title' => 'Neuer Kundenfall eingegangen', 'content' => 'Ein neuer Kundenfall ist eingegangen: {case_subject}. Bitte prüfen Sie die Details und nehmen Sie Kontakt mit dem Kunden auf. - {organization_name}'],
            'meeting' => ['title' => 'Neuer Termin geplant', 'content' => '{meeting_subject} ist für den {meeting_date} um {meeting_time} geplant. Teilnehmende: {attendee_count}. Bitte prüfen Sie die Details und bereiten Sie sich vor. - {organization_name}'],
        ],
        'es' => [
            'lead' => ['title' => 'Nuevo contacto potencial recibido', 'content' => 'Se ha recibido un nuevo contacto potencial, {lead_name}. Haz seguimiento para conocer sus necesidades de seguro y ofrecer soluciones adecuadas. - {organization_name}'],
            'opportunity' => ['title' => 'Nueva oportunidad de venta', 'content' => 'Se ha registrado para {account_name} la oportunidad {opportunity_name}, por un valor de {amount}. Fecha prevista de cierre: {close_date}. Revísala y haz seguimiento. - {organization_name}'],
            'account' => ['title' => 'Cuenta creada correctamente', 'content' => 'La cuenta de {account_name} se ha creado correctamente. Ya puedes gestionar la relación con el cliente y las actividades de seguros relacionadas en Kakbima. - {organization_name}'],
            'quote' => ['title' => 'Nuevo presupuesto de seguro creado', 'content' => 'Se ha creado el presupuesto de seguro n.º {quote_number} para {account_name}. Importe total: {total_amount}. Válido hasta {valid_until}. Haz seguimiento con el cliente. - {organization_name}'],
            'case' => ['title' => 'Nuevo caso de cliente recibido', 'content' => 'Se ha recibido un nuevo caso de cliente: {case_subject}. Revisa los detalles y contacta con el cliente. - {organization_name}'],
            'meeting' => ['title' => 'Nueva reunión programada', 'content' => '{meeting_subject} está programada para el {meeting_date} a las {meeting_time}. Asistentes: {attendee_count}. Revisa los detalles y prepárate. - {organization_name}'],
        ],
        'fr' => [
            'lead' => ['title' => 'Nouveau prospect reçu', 'content' => 'Un nouveau prospect, {lead_name}, a été reçu. Prenez contact pour comprendre ses besoins en assurance et lui proposer des solutions adaptées. - {organization_name}'],
            'opportunity' => ['title' => 'Nouvelle opportunité commerciale', 'content' => 'L’opportunité commerciale {opportunity_name}, d’un montant de {amount}, a été enregistrée pour {account_name}. Date de clôture prévue : {close_date}. Veuillez examiner et assurer le suivi. - {organization_name}'],
            'account' => ['title' => 'Compte créé avec succès', 'content' => 'Le compte de {account_name} a été créé avec succès. Vous pouvez désormais gérer la relation client et les activités d’assurance associées dans Kakbima. - {organization_name}'],
            'quote' => ['title' => 'Nouveau devis d’assurance créé', 'content' => 'Le devis d’assurance n° {quote_number} a été créé pour {account_name}. Montant total : {total_amount}. Valable jusqu’au {valid_until}. Assurez le suivi auprès du client. - {organization_name}'],
            'case' => ['title' => 'Nouveau dossier client reçu', 'content' => 'Un nouveau dossier client a été reçu : {case_subject}. Consultez les détails et prenez contact avec le client. - {organization_name}'],
            'meeting' => ['title' => 'Nouvelle réunion planifiée', 'content' => '{meeting_subject} est prévue le {meeting_date} à {meeting_time}. Participants : {attendee_count}. Consultez les détails et préparez-vous. - {organization_name}'],
        ],
        'ga' => [
            'lead' => ['title' => 'Luaidhe nua faighte', 'content' => 'Fuarthas luaidhe nua, {lead_name}. Déan teagmháil chun riachtanais árachais an duine a thuiscint agus réitigh oiriúnacha a phlé. - {organization_name}'],
            'opportunity' => ['title' => 'Deis díolacháin nua', 'content' => 'Taifeadadh an deis díolacháin {opportunity_name}, ar fiú {amount} í, do {account_name}. Dáta dúnta ionchais: {close_date}. Déan athbhreithniú agus obair leantach. - {organization_name}'],
            'account' => ['title' => 'Cruthaíodh an cuntas go rathúil', 'content' => 'Cruthaíodh cuntas {account_name} go rathúil. Is féidir leat an caidreamh leis an gcustaiméir agus na gníomhaíochtaí árachais gaolmhara a bhainistiú in Kakbima anois. - {organization_name}'],
            'quote' => ['title' => 'Cruthaíodh luachan árachais nua', 'content' => 'Cruthaíodh luachan árachais #{quote_number} do {account_name}. Iomlán: {total_amount}. Bailí go dtí {valid_until}. Déan teagmháil leis an gcustaiméir. - {organization_name}'],
            'case' => ['title' => 'Cás custaiméara nua faighte', 'content' => 'Fuarthas cás nua custaiméara: {case_subject}. Athbhreithnigh na sonraí agus déan teagmháil leis an gcustaiméir. - {organization_name}'],
            'meeting' => ['title' => 'Cruinniú nua sceidealaithe', 'content' => 'Tá {meeting_subject} sceidealaithe don {meeting_date} ag {meeting_time}. Rannpháirtithe: {attendee_count}. Athbhreithnigh na sonraí agus ullmhaigh. - {organization_name}'],
        ],
        'ha' => [
            'lead' => ['title' => 'An karɓi sabon mai yuwuwar zama abokin ciniki', 'content' => 'An karɓi sabon mai yuwuwar zama abokin ciniki, {lead_name}. Tuntuɓe shi domin fahimtar bukatun inshoransa da tattauna hanyoyin da suka dace. - {organization_name}'],
            'opportunity' => ['title' => 'Sabuwar damar tallace-tallace', 'content' => 'An yi rajistar damar tallace-tallace {opportunity_name} mai darajar {amount} ga {account_name}. Ranar kammalawa da ake sa ran: {close_date}. Duba bayanin kuma bi diddigi. - {organization_name}'],
            'account' => ['title' => 'An ƙirƙiri asusu cikin nasara', 'content' => 'An ƙirƙiri asusun {account_name} cikin nasara. Yanzu za ku iya sarrafa hulɗar abokin ciniki da ayyukan inshora masu alaƙa a Kakbima. - {organization_name}'],
            'quote' => ['title' => 'An ƙirƙiri sabon ƙiyasin inshora', 'content' => 'An ƙirƙiri ƙiyasin inshora mai lamba #{quote_number} ga {account_name}. Jimillar kuɗi: {total_amount}. Yana aiki har zuwa {valid_until}. Bi diddigi tare da abokin ciniki. - {organization_name}'],
            'case' => ['title' => 'An karɓi sabon shari’ar abokin ciniki', 'content' => 'An karɓi sabuwar shari’ar abokin ciniki: {case_subject}. Duba bayanan kuma tuntuɓi abokin cinikin. - {organization_name}'],
            'meeting' => ['title' => 'An tsara sabon taro', 'content' => 'An tsara {meeting_subject} a ranar {meeting_date} da ƙarfe {meeting_time}. Mahalarta: {attendee_count}. Duba bayanan kuma shirya. - {organization_name}'],
        ],
        'he' => [
            'lead' => ['title' => 'התקבל ליד חדש', 'content' => 'התקבל ליד חדש, {lead_name}. צרו קשר כדי להבין את צורכי הביטוח שלו ולדון בפתרונות מתאימים. - {organization_name}'],
            'opportunity' => ['title' => 'הזדמנות מכירה חדשה', 'content' => 'הזדמנות המכירה {opportunity_name} בסך {amount} נרשמה עבור {account_name}. תאריך סגירה צפוי: {close_date}. בדקו את הפרטים ובצעו מעקב. - {organization_name}'],
            'account' => ['title' => 'החשבון נוצר בהצלחה', 'content' => 'החשבון של {account_name} נוצר בהצלחה. כעת ניתן לנהל ב-Kakbima את קשרי הלקוחות ואת פעילויות הביטוח הקשורות. - {organization_name}'],
            'quote' => ['title' => 'הצעת ביטוח חדשה נוצרה', 'content' => 'הצעת ביטוח מספר #{quote_number} נוצרה עבור {account_name}. סכום כולל: {total_amount}. בתוקף עד {valid_until}. בצעו מעקב מול הלקוח. - {organization_name}'],
            'case' => ['title' => 'התקבל תיק לקוח חדש', 'content' => 'התקבל תיק לקוח חדש: {case_subject}. בדקו את הפרטים וחזרו ללקוח. - {organization_name}'],
            'meeting' => ['title' => 'נקבעה פגישה חדשה', 'content' => '{meeting_subject} נקבעה לתאריך {meeting_date} בשעה {meeting_time}. משתתפים: {attendee_count}. בדקו את הפרטים והתכוננו לפגישה. - {organization_name}'],
        ],
        'hi' => [
            'lead' => ['title' => 'नई संभावित ग्राहक जानकारी प्राप्त हुई', 'content' => 'नई संभावित ग्राहक जानकारी, {lead_name}, प्राप्त हुई है। उनकी बीमा आवश्यकताओं को समझने और उपयुक्त समाधानों पर चर्चा करने के लिए संपर्क करें। - {organization_name}'],
            'opportunity' => ['title' => 'बिक्री का नया अवसर', 'content' => '{account_name} के लिए {amount} मूल्य का नया बिक्री अवसर {opportunity_name} दर्ज किया गया है। अपेक्षित समापन तिथि: {close_date}। समीक्षा करें और आगे संपर्क करें। - {organization_name}'],
            'account' => ['title' => 'खाता सफलतापूर्वक बनाया गया', 'content' => '{account_name} का खाता सफलतापूर्वक बनाया गया है। अब आप Kakbima में ग्राहक संबंध और संबंधित बीमा गतिविधियों का प्रबंधन कर सकते हैं। - {organization_name}'],
            'quote' => ['title' => 'बीमा का नया कोटेशन बनाया गया', 'content' => '{account_name} के लिए बीमा कोटेशन #{quote_number} बनाया गया है। कुल राशि: {total_amount}। {valid_until} तक मान्य। ग्राहक से संपर्क करें। - {organization_name}'],
            'case' => ['title' => 'ग्राहक का नया मामला प्राप्त हुआ', 'content' => 'ग्राहक का नया मामला प्राप्त हुआ है: {case_subject}। विवरण देखें और ग्राहक से संपर्क करें। - {organization_name}'],
            'meeting' => ['title' => 'नई मीटिंग निर्धारित हुई', 'content' => '{meeting_subject} की मीटिंग {meeting_date} को {meeting_time} पर निर्धारित है। उपस्थित लोग: {attendee_count}। विवरण देखें और तैयारी करें। - {organization_name}'],
        ],
        'it' => [
            'lead' => ['title' => 'Nuovo contatto potenziale ricevuto', 'content' => 'È stato ricevuto un nuovo contatto potenziale, {lead_name}. Contattalo per comprendere le sue esigenze assicurative e valutare soluzioni adeguate. - {organization_name}'],
            'opportunity' => ['title' => 'Nuova opportunità di vendita', 'content' => 'L’opportunità {opportunity_name}, del valore di {amount}, è stata registrata per {account_name}. Data di chiusura prevista: {close_date}. Esamina e ricontatta il cliente. - {organization_name}'],
            'account' => ['title' => 'Account creato correttamente', 'content' => 'L’account di {account_name} è stato creato correttamente. Ora puoi gestire in Kakbima la relazione con il cliente e le attività assicurative correlate. - {organization_name}'],
            'quote' => ['title' => 'Nuovo preventivo assicurativo creato', 'content' => 'Il preventivo assicurativo n. #{quote_number} è stato creato per {account_name}. Importo totale: {total_amount}. Valido fino al {valid_until}. Ricontatta il cliente. - {organization_name}'],
            'case' => ['title' => 'Nuova pratica cliente ricevuta', 'content' => 'È stata ricevuta una nuova pratica cliente: {case_subject}. Esamina i dettagli e ricontatta il cliente. - {organization_name}'],
            'meeting' => ['title' => 'Nuova riunione pianificata', 'content' => '{meeting_subject} è programmata per il {meeting_date} alle {meeting_time}. Partecipanti: {attendee_count}. Esamina i dettagli e preparati. - {organization_name}'],
        ],
        'ja' => [
            'lead' => ['title' => '新しい見込み顧客を受信しました', 'content' => '新しい見込み顧客 {lead_name} を受信しました。保険に関するニーズを確認し、適切な提案を検討するために連絡してください。 - {organization_name}'],
            'opportunity' => ['title' => '新しい営業機会', 'content' => '{account_name} に対する金額 {amount} の営業機会「{opportunity_name}」が登録されました。予定終了日：{close_date}。内容を確認してフォローアップしてください。 - {organization_name}'],
            'account' => ['title' => 'アカウントを作成しました', 'content' => '{account_name} のアカウントが正常に作成されました。Kakbima で顧客関係と関連する保険業務を管理できます。 - {organization_name}'],
            'quote' => ['title' => '新しい保険見積もりを作成しました', 'content' => '{account_name} の保険見積もり #{quote_number} が作成されました。合計金額：{total_amount}。有効期限：{valid_until}。顧客にフォローアップしてください。 - {organization_name}'],
            'case' => ['title' => '新しい顧客案件を受信しました', 'content' => '新しい顧客案件を受信しました：{case_subject}。詳細を確認し、顧客に連絡してください。 - {organization_name}'],
            'meeting' => ['title' => '新しい会議が予定されました', 'content' => '{meeting_subject} は {meeting_date} の {meeting_time} に予定されています。参加者：{attendee_count}。詳細を確認して準備してください。 - {organization_name}'],
        ],
        'ko' => [
            'lead' => ['title' => '새 잠재 고객 접수', 'content' => '새 잠재 고객 {lead_name}이(가) 접수되었습니다. 보험 관련 요구사항을 파악하고 적합한 솔루션을 논의하기 위해 연락하세요. - {organization_name}'],
            'opportunity' => ['title' => '새로운 영업 기회', 'content' => '{account_name}의 {amount} 규모 영업 기회 {opportunity_name}이(가) 등록되었습니다. 예상 종료일: {close_date}. 내용을 검토하고 후속 조치를 진행하세요. - {organization_name}'],
            'account' => ['title' => '계정이 생성되었습니다', 'content' => '{account_name} 계정이 성공적으로 생성되었습니다. 이제 Kakbima에서 고객 관계와 관련 보험 업무를 관리할 수 있습니다. - {organization_name}'],
            'quote' => ['title' => '새 보험 견적 생성', 'content' => '{account_name}의 보험 견적 #{quote_number}이(가) 생성되었습니다. 총액: {total_amount}. 유효 기간: {valid_until}. 고객에게 후속 연락을 진행하세요. - {organization_name}'],
            'case' => ['title' => '새 고객 사례 접수', 'content' => '새 고객 사례가 접수되었습니다: {case_subject}. 세부 내용을 확인하고 고객에게 연락하세요. - {organization_name}'],
            'meeting' => ['title' => '새 회의 일정 등록', 'content' => '{meeting_subject} 회의가 {meeting_date} {meeting_time}에 예정되어 있습니다. 참석자: {attendee_count}. 세부 내용을 확인하고 준비하세요. - {organization_name}'],
        ],
        'pl' => [
            'lead' => ['title' => 'Otrzymano nowego potencjalnego klienta', 'content' => 'Otrzymano nowego potencjalnego klienta: {lead_name}. Skontaktuj się z nim, aby poznać jego potrzeby ubezpieczeniowe i omówić odpowiednie rozwiązania. - {organization_name}'],
            'opportunity' => ['title' => 'Nowa szansa sprzedaży', 'content' => 'Szansa sprzedaży {opportunity_name} o wartości {amount} została zarejestrowana dla {account_name}. Przewidywana data zamknięcia: {close_date}. Sprawdź szczegóły i podejmij dalsze działania. - {organization_name}'],
            'account' => ['title' => 'Konto zostało utworzone', 'content' => 'Konto {account_name} zostało pomyślnie utworzone. Możesz teraz zarządzać relacją z klientem i powiązanymi działaniami ubezpieczeniowymi w Kakbima. - {organization_name}'],
            'quote' => ['title' => 'Utworzono nową ofertę ubezpieczenia', 'content' => 'Oferta ubezpieczenia nr #{quote_number} została utworzona dla {account_name}. Łączna kwota: {total_amount}. Ważna do {valid_until}. Skontaktuj się z klientem. - {organization_name}'],
            'case' => ['title' => 'Otrzymano nową sprawę klienta', 'content' => 'Otrzymano nową sprawę klienta: {case_subject}. Sprawdź szczegóły i skontaktuj się z klientem. - {organization_name}'],
            'meeting' => ['title' => 'Zaplanowano nowe spotkanie', 'content' => '{meeting_subject} zaplanowano na {meeting_date} o {meeting_time}. Liczba uczestników: {attendee_count}. Sprawdź szczegóły i przygotuj się. - {organization_name}'],
        ],
        'pt' => [
            'lead' => ['title' => 'Novo potencial cliente recebido', 'content' => 'Foi recebido um novo potencial cliente, {lead_name}. Entre em contacto para compreender as suas necessidades de seguro e apresentar soluções adequadas. - {organization_name}'],
            'opportunity' => ['title' => 'Nova oportunidade de venda', 'content' => 'A oportunidade {opportunity_name}, no valor de {amount}, foi registada para {account_name}. Data prevista de fecho: {close_date}. Analise e faça o acompanhamento. - {organization_name}'],
            'account' => ['title' => 'Conta criada com sucesso', 'content' => 'A conta de {account_name} foi criada com sucesso. Já pode gerir a relação com o cliente e as atividades de seguro relacionadas no Kakbima. - {organization_name}'],
            'quote' => ['title' => 'Novo orçamento de seguro criado', 'content' => 'O orçamento de seguro n.º {quote_number} foi criado para {account_name}. Valor total: {total_amount}. Válido até {valid_until}. Faça o acompanhamento junto do cliente. - {organization_name}'],
            'case' => ['title' => 'Novo caso de cliente recebido', 'content' => 'Foi recebido um novo caso de cliente: {case_subject}. Consulte os detalhes e entre em contacto com o cliente. - {organization_name}'],
            'meeting' => ['title' => 'Nova reunião agendada', 'content' => '{meeting_subject} está agendada para {meeting_date}, às {meeting_time}. Participantes: {attendee_count}. Consulte os detalhes e prepare-se. - {organization_name}'],
        ],
        'ru' => [
            'lead' => ['title' => 'Получен новый потенциальный клиент', 'content' => 'Получен новый потенциальный клиент: {lead_name}. Свяжитесь с ним, чтобы выяснить потребности в страховании и обсудить подходящие решения. - {organization_name}'],
            'opportunity' => ['title' => 'Новая возможность продажи', 'content' => 'Для {account_name} зарегистрирована возможность продажи {opportunity_name} на сумму {amount}. Предполагаемая дата закрытия: {close_date}. Проверьте информацию и выполните дальнейшие действия. - {organization_name}'],
            'account' => ['title' => 'Аккаунт успешно создан', 'content' => 'Аккаунт {account_name} успешно создан. Теперь вы можете управлять отношениями с клиентом и связанными страховыми операциями в Kakbima. - {organization_name}'],
            'quote' => ['title' => 'Создано новое страховое предложение', 'content' => 'Для {account_name} создано страховое предложение № {quote_number}. Общая сумма: {total_amount}. Действительно до {valid_until}. Свяжитесь с клиентом для уточнения. - {organization_name}'],
            'case' => ['title' => 'Получено новое обращение клиента', 'content' => 'Получено новое обращение клиента: {case_subject}. Проверьте сведения и свяжитесь с клиентом. - {organization_name}'],
            'meeting' => ['title' => 'Назначена новая встреча', 'content' => '{meeting_subject} назначена на {meeting_date} в {meeting_time}. Участники: {attendee_count}. Проверьте сведения и подготовьтесь. - {organization_name}'],
        ],
        'sn' => [
            'lead' => ['title' => 'Mutengi mutsva angangofarira agamuchirwa', 'content' => 'Mutengi mutsva angangofarira, {lead_name}, agamuchirwa. Taura naye kuti unzwisise zvinodiwa neinishuwarenzi uye mokurukura mhinduro dzakakodzera. - {organization_name}'],
            'opportunity' => ['title' => 'Mukana mutsva wekutengesa', 'content' => 'Mukana wekutengesa {opportunity_name} une kukosha kwe{amount} wanyoreswa kuna {account_name}. Zuva rinotarisirwa kuvharwa: {close_date}. Ongorora uye utevere. - {organization_name}'],
            'account' => ['title' => 'Akaundi yagadzirwa zvinobudirira', 'content' => 'Akaundi ya{account_name} yagadzirwa zvinobudirira. Iye zvino unogona kutarisira hukama nemutengi nezviitiko zveinishuwarenzi muKakbima. - {organization_name}'],
            'quote' => ['title' => 'Mutengo mutsva weinishuwarenzi wagadzirwa', 'content' => 'Mutengo weinishuwarenzi #{quote_number} wagadzirwa kuna {account_name}. Mari yose: {total_amount}. Unoshanda kusvika {valid_until}. Tevera nemutengi. - {organization_name}'],
            'case' => ['title' => 'Nyaya itsva yemutengi yagamuchirwa', 'content' => 'Nyaya itsva yemutengi yagamuchirwa: {case_subject}. Ongorora mashoko uye taura nemutengi. - {organization_name}'],
            'meeting' => ['title' => 'Musangano mutsva warongwa', 'content' => '{meeting_subject} warongwa musi wa{meeting_date} nenguva ya{meeting_time}. Vatori vechikamu: {attendee_count}. Ongorora mashoko uye gadzirira. - {organization_name}'],
        ],
        'so' => [
            'lead' => ['title' => 'Macmiil cusub oo suurtagal ah ayaa la helay', 'content' => 'Waxaa la helay macmiil cusub oo suurtagal ah, {lead_name}. La xiriir si aad u fahamto baahiyihiisa caymis oo aad uga wada hadashaan xalal ku habboon. - {organization_name}'],
            'opportunity' => ['title' => 'Fursad iib oo cusub', 'content' => 'Fursadda iibka {opportunity_name} oo qiimaheedu yahay {amount} ayaa loo diiwaangeliyey {account_name}. Taariikhda la filayo in la dhammeeyo: {close_date}. Dib u eeg oo la soco. - {organization_name}'],
            'account' => ['title' => 'Akoonka si guul leh ayaa loo sameeyay', 'content' => 'Akoonka {account_name} si guul leh ayaa loo sameeyay. Hadda waxaad Kakbima ku maamuli kartaa xiriirka macmiilka iyo hawlaha caymiska ee la xiriira. - {organization_name}'],
            'quote' => ['title' => 'Qiimeyn caymis oo cusub ayaa la sameeyay', 'content' => 'Qiimeynta caymiska #{quote_number} ayaa loo sameeyay {account_name}. Wadarta lacagta: {total_amount}. Waxay shaqaynaysaa ilaa {valid_until}. La xiriir macmiilka. - {organization_name}'],
            'case' => ['title' => 'Kiis cusub oo macmiil ayaa la helay', 'content' => 'Kiis cusub oo macmiil ayaa la helay: {case_subject}. Dib u eeg faahfaahinta oo la xiriir macmiilka. - {organization_name}'],
            'meeting' => ['title' => 'Kulan cusub ayaa la qorsheeyay', 'content' => '{meeting_subject} waxaa loo qorsheeyay {meeting_date} saacadda {meeting_time}. Ka qaybgalayaasha: {attendee_count}. Dib u eeg faahfaahinta oo diyaar garow. - {organization_name}'],
        ],
        'sw' => [
            'lead' => ['title' => 'Mteja mtarajiwa mpya amepokelewa', 'content' => 'Mteja mtarajiwa mpya, {lead_name}, amepokelewa. Wasiliana naye ili kuelewa mahitaji yake ya bima na kujadili suluhisho zinazofaa. - {organization_name}'],
            'opportunity' => ['title' => 'Fursa mpya ya mauzo', 'content' => 'Fursa ya mauzo {opportunity_name} yenye thamani ya {amount} imerekodiwa kwa {account_name}. Tarehe inayotarajiwa ya kukamilika: {close_date}. Kagua na ufuatilie. - {organization_name}'],
            'account' => ['title' => 'Akaunti imeundwa kikamilifu', 'content' => 'Akaunti ya {account_name} imeundwa kikamilifu. Sasa unaweza kusimamia uhusiano wa mteja na shughuli zinazohusiana na bima kupitia Kakbima. - {organization_name}'],
            'quote' => ['title' => 'Nukuu mpya ya bima imeundwa', 'content' => 'Nukuu ya bima #{quote_number} imeundwa kwa {account_name}. Jumla ya kiasi: {total_amount}. Ni halali hadi {valid_until}. Fuatilia na mteja. - {organization_name}'],
            'case' => ['title' => 'Kesi mpya ya mteja imepokelewa', 'content' => 'Kesi mpya ya mteja imepokelewa: {case_subject}. Kagua maelezo na uwasiliane na mteja. - {organization_name}'],
            'meeting' => ['title' => 'Mkutano mpya umepangwa', 'content' => '{meeting_subject} umepangwa tarehe {meeting_date} saa {meeting_time}. Washiriki: {attendee_count}. Kagua maelezo na ujiandae. - {organization_name}'],
        ],
        'tr' => [
            'lead' => ['title' => 'Yeni potansiyel müşteri alındı', 'content' => 'Yeni bir potansiyel müşteri, {lead_name}, alındı. Sigorta ihtiyaçlarını anlamak ve uygun çözümleri görüşmek için iletişime geçin. - {organization_name}'],
            'opportunity' => ['title' => 'Yeni satış fırsatı', 'content' => '{account_name} için {amount} değerindeki {opportunity_name} satış fırsatı kaydedildi. Beklenen kapanış tarihi: {close_date}. İnceleyin ve takip edin. - {organization_name}'],
            'account' => ['title' => 'Hesap başarıyla oluşturuldu', 'content' => '{account_name} hesabı başarıyla oluşturuldu. Artık Kakbima üzerinden müşteri ilişkisini ve ilgili sigorta faaliyetlerini yönetebilirsiniz. - {organization_name}'],
            'quote' => ['title' => 'Yeni sigorta teklifi oluşturuldu', 'content' => '{account_name} için #{quote_number} numaralı sigorta teklifi oluşturuldu. Toplam tutar: {total_amount}. Son geçerlilik tarihi: {valid_until}. Müşteriyle takip görüşmesi yapın. - {organization_name}'],
            'case' => ['title' => 'Yeni müşteri talebi alındı', 'content' => 'Yeni bir müşteri talebi alındı: {case_subject}. Ayrıntıları inceleyin ve müşteriyle iletişime geçin. - {organization_name}'],
            'meeting' => ['title' => 'Yeni toplantı planlandı', 'content' => '{meeting_subject}, {meeting_date} tarihinde saat {meeting_time} için planlandı. Katılımcı sayısı: {attendee_count}. Ayrıntıları inceleyip hazırlanın. - {organization_name}'],
        ],
        'xh' => [
            'lead' => ['title' => 'Kufunyenwe umntu omtsha onokuba ngumthengi', 'content' => 'Kufunyenwe umntu omtsha onokuba ngumthengi, {lead_name}. Qhagamshelana naye ukuze uqonde iimfuno zakhe ze-inshorensi nize nixoxe ngezisombululo ezifanelekileyo. - {organization_name}'],
            'opportunity' => ['title' => 'Ithuba elitsha lokuthengisa', 'content' => 'Ithuba lokuthengisa {opportunity_name} elixabisa {amount} lirekhodwe kwi-{account_name}. Umhla olindelekileyo wokuvalwa: {close_date}. Hlola uze ulandelele. - {organization_name}'],
            'account' => ['title' => 'Iakhawunti yenziwe ngempumelelo', 'content' => 'Iakhawunti ka-{account_name} yenziwe ngempumelelo. Ngoku ungalawula ubudlelwane nomthengi nemisebenzi ye-inshorensi ehambelanayo kwiKakbima. - {organization_name}'],
            'quote' => ['title' => 'Kwenziwe ikowuteshini entsha ye-inshorensi', 'content' => 'Ikowuteshini ye-inshorensi #{quote_number} yenzelwe u-{account_name}. Isixa sisonke: {total_amount}. Isebenza kude kube {valid_until}. Landela umthengi. - {organization_name}'],
            'case' => ['title' => 'Kufunyenwe ityala elitsha lomthengi', 'content' => 'Kufunyenwe ityala elitsha lomthengi: {case_subject}. Hlola iinkcukacha uze uqhagamshelane nomthengi. - {organization_name}'],
            'meeting' => ['title' => 'Kucwangciswe intlanganiso entsha', 'content' => '{meeting_subject} icwangciselwe umhla we-{meeting_date} ngo-{meeting_time}. Abathathi-nxaxheba: {attendee_count}. Hlola iinkcukacha uze uzilungiselele. - {organization_name}'],
        ],
        'yo' => [
            'lead' => ['title' => 'A ti gba ẹni tó lè di oníbàárà tuntun', 'content' => 'A ti gba ẹni tuntun tó lè di oníbàárà, {lead_name}. Kàn sí i láti mọ àwọn àìní ìdánilójú rẹ̀ àti láti jíròrò àwọn ojútùú tó yẹ. - {organization_name}'],
            'opportunity' => ['title' => 'Àǹfààní títà tuntun', 'content' => 'A ti forúkọ àǹfààní títà {opportunity_name} tó ní iye {amount} sílẹ̀ fún {account_name}. Ọjọ́ tí a retí láti parí: {close_date}. Ṣàyẹ̀wò kí o sì tẹ̀lé e. - {organization_name}'],
            'account' => ['title' => 'A ti ṣẹ̀dá àkọọ́lẹ̀ náà dáadáa', 'content' => 'A ti ṣẹ̀dá àkọọ́lẹ̀ {account_name} dáadáa. O lè ṣàkóso ìbáṣepọ̀ oníbàárà àti àwọn iṣẹ́ ìdánilójú tó jọ mọ́ ọn ní Kakbima báyìí. - {organization_name}'],
            'quote' => ['title' => 'A ti ṣẹ̀dá ìṣírò iye ìdánilójú tuntun', 'content' => 'A ti ṣẹ̀dá ìṣírò iye ìdánilójú #{quote_number} fún {account_name}. Àpapọ̀ iye owó: {total_amount}. Ó wúlò títí di {valid_until}. Tẹ̀lé oníbàárà náà. - {organization_name}'],
            'case' => ['title' => 'A ti gba ẹjọ́ oníbàárà tuntun', 'content' => 'A ti gba ẹjọ́ oníbàárà tuntun: {case_subject}. Ṣàyẹ̀wò àlàyé rẹ̀ kí o sì kàn sí oníbàárà náà. - {organization_name}'],
            'meeting' => ['title' => 'A ti ṣètò ìpàdé tuntun', 'content' => 'A ti ṣètò {meeting_subject} fún {meeting_date} ní {meeting_time}. Àwọn olùkópa: {attendee_count}. Ṣàyẹ̀wò àlàyé kí o sì múra sílẹ̀. - {organization_name}'],
        ],
        'zh' => [
            'lead' => ['title' => '收到新的潜在客户', 'content' => '已收到新的潜在客户 {lead_name}。请跟进，了解其保险需求并讨论合适的解决方案。- {organization_name}'],
            'opportunity' => ['title' => '新的销售机会', 'content' => '已为 {account_name} 记录销售机会“{opportunity_name}”，金额为 {amount}。预计成交日期：{close_date}。请查看并跟进。- {organization_name}'],
            'account' => ['title' => '账户创建成功', 'content' => '{account_name} 的账户已成功创建。现在可以在 Kakbima 中管理客户关系及相关保险业务。- {organization_name}'],
            'quote' => ['title' => '新的保险报价已创建', 'content' => '已为 {account_name} 创建保险报价 #{quote_number}。总金额：{total_amount}。有效期至 {valid_until}。请跟进客户。- {organization_name}'],
            'case' => ['title' => '收到新的客户事项', 'content' => '已收到新的客户事项：{case_subject}。请查看详情并联系客户跟进。- {organization_name}'],
            'meeting' => ['title' => '已安排新会议', 'content' => '{meeting_subject} 已安排于 {meeting_date} {meeting_time} 举行。参会人数：{attendee_count}。请查看详情并做好准备。- {organization_name}'],
        ],
        'zu' => [
            'lead' => ['title' => 'Kutholwe ikhasimende elisha elingaba khona', 'content' => 'Kutholwe ikhasimende elisha elingaba khona, {lead_name}. Xhumana nalo ukuze uqonde izidingo zalo zomshwalense futhi nixoxe ngezixazululo ezifanele. - {organization_name}'],
            'opportunity' => ['title' => 'Ithuba elisha lokuthengisa', 'content' => 'Ithuba lokuthengisa elithi {opportunity_name}, elibiza {amount}, lirekhodwe ku-{account_name}. Usuku olulindelekile lokuvala: {close_date}. Buyekeza bese uyalilandela. - {organization_name}'],
            'account' => ['title' => 'I-akhawunti idalwe ngempumelelo', 'content' => 'I-akhawunti ka-{account_name} idalwe ngempumelelo. Manje usungaphatha ubudlelwano bekhasimende nemisebenzi yomshwalense ehlobene ku-Kakbima. - {organization_name}'],
            'quote' => ['title' => 'Kudalwe isilinganiso esisha somshwalense', 'content' => 'Isilinganiso somshwalense #{quote_number} sidalelwe u-{account_name}. Isamba semali: {total_amount}. Sisebenza kuze kube {valid_until}. Landela ikhasimende. - {organization_name}'],
            'case' => ['title' => 'Kutholwe udaba olusha lwekhasimende', 'content' => 'Kutholwe udaba olusha lwekhasimende: {case_subject}. Buyekeza imininingwane bese uthintana nekhasimende. - {organization_name}'],
            'meeting' => ['title' => 'Kuhlelwe umhlangano omusha', 'content' => '{meeting_subject} uhlelelwe umhla ka-{meeting_date} ngo-{meeting_time}. Ababambiqhaza: {attendee_count}. Buyekeza imininingwane bese uzilungiselela. - {organization_name}'],
        ],
    ];


    /**
     * Locale-specific wording overrides for cases where regional usage differs.
     * Any template not listed here inherits its base-language translation.
     *
     * @var array<string, array<string, array{title?: string, content?: string}>>
     */
    private const array LOCALE_OVERRIDES = [
        'pt-br' => [
            'lead' => [
                'content' => 'Um novo potencial cliente, {lead_name}, foi recebido. Entre em contato para entender suas necessidades de seguro e apresentar soluções adequadas. - {organization_name}',
            ],
            'opportunity' => [
                'content' => 'A oportunidade de venda {opportunity_name}, no valor de {amount}, foi registrada para {account_name}. Data prevista de fechamento: {close_date}. Analise e faça o acompanhamento. - {organization_name}',
            ],
            'account' => [
                'content' => 'A conta de {account_name} foi criada com sucesso. Agora você pode gerenciar o relacionamento com o cliente e as atividades de seguro relacionadas no Kakbima. - {organization_name}',
            ],
            'quote' => [
                'title' => 'Nova cotação de seguro criada',
                'content' => 'A cotação de seguro nº {quote_number} foi criada para {account_name}. Valor total: {total_amount}. Válida até {valid_until}. Faça o acompanhamento com o cliente. - {organization_name}',
            ],
            'case' => [
                'content' => 'Um novo caso de cliente foi recebido: {case_subject}. Consulte os detalhes e entre em contato com o cliente. - {organization_name}',
            ],
            'meeting' => [
                'content' => '{meeting_subject} está agendada para {meeting_date}, às {meeting_time}. Participantes: {attendee_count}. Consulte os detalhes e prepare-se. - {organization_name}',
            ],
        ],
        'pt-pt' => [
            'lead' => [
                'content' => 'Foi recebido um novo potencial cliente, {lead_name}. Entre em contacto para compreender as suas necessidades de seguro e apresentar soluções adequadas. - {organization_name}',
            ],
            'opportunity' => [
                'content' => 'A oportunidade de venda {opportunity_name}, no valor de {amount}, foi registada para {account_name}. Data prevista de conclusão: {close_date}. Analise e faça o acompanhamento. - {organization_name}',
            ],
            'quote' => [
                'title' => 'Novo orçamento de seguro criado',
                'content' => 'O orçamento de seguro n.º {quote_number} foi criado para {account_name}. Valor total: {total_amount}. Válido até {valid_until}. Faça o acompanhamento junto do cliente. - {organization_name}',
            ],
        ],
        'pt-mz' => [
            'lead' => [
                'content' => 'Foi recebido um novo potencial cliente, {lead_name}. Entre em contacto para compreender as suas necessidades de seguro e apresentar soluções adequadas. - {organization_name}',
            ],
            'quote' => [
                'title' => 'Novo orçamento de seguro criado',
                'content' => 'O orçamento de seguro n.º {quote_number} foi criado para {account_name}. Valor total: {total_amount}. Válido até {valid_until}. Faça o acompanhamento junto do cliente. - {organization_name}',
            ],
        ],
    ];

    /**
     * Template metadata shared by all notification channels.
     *
     * @var array<string, string>
     */
    private const array TEMPLATE_NAMES = [
        'lead' => 'Create lead',
        'opportunity' => 'Create opportunity',
        'account' => 'Create account',
        'quote' => 'Create quote',
        'case' => 'Create case',
        'meeting' => 'Create meeting',
    ];

    /**
     * Seed notification templates and their translations.
     */
    public function run(): void
    {
        $languageFile = resource_path('lang/language.json');

        if (!is_file($languageFile)) {
            $this->command?->error("Language file not found: {$languageFile}");

            return;
        }

        $languages = json_decode(file_get_contents($languageFile), true);

        if (!is_array($languages)) {
            $this->command?->error('The language file contains invalid JSON.');

            return;
        }

        // Include the complete supported locale list even if the language
        // configuration file has not yet been updated with every locale.
        $configuredLocales = collect($languages)
            ->pluck('code')
            ->filter(fn($code) => is_string($code) && $code !== '')
            ->map(fn($code) => strtolower(str_replace('_', '-', trim($code))))
            ->merge(array_keys(self::LOCALE_BASES))
            ->unique()
            ->values();

        $organizationIds = User::query()
            ->where('type', 'organization')
            ->pluck('id')
            ->push(1)
            ->unique()
            ->values();

        DB::transaction(function () use ($configuredLocales, $organizationIds): void {
            foreach (['twilio', 'slack'] as $notificationType) {
                foreach (self::TEMPLATE_NAMES as $templateKey => $templateName) {
                    $template = NotificationTemplate::updateOrCreate(
                        [
                            'name' => $templateName,
                            'type' => $notificationType,
                        ],
                        [
                            'name' => $templateName,
                            'type' => $notificationType,
                        ]
                    );

                    foreach ($organizationIds as $organizationId) {
                        foreach ($configuredLocales as $locale) {
                            $baseLanguage = self::LOCALE_BASES[$locale]
                                ?? $this->resolveBaseLanguage($locale);

                            $translation = array_merge(
                                self::TRANSLATIONS[$baseLanguage][$templateKey]
                                ?? self::TRANSLATIONS['en'][$templateKey],
                                self::LOCALE_OVERRIDES[$locale][$templateKey] ?? []
                            );

                            NotificationTemplateLang::updateOrCreate(
                                [
                                    'parent_id' => $template->id,
                                    'lang' => $locale,
                                    'created_by' => $organizationId,
                                ],
                                [
                                    'title' => $translation['title'],
                                    'notification_template_content' => $translation['content'],
                                ]
                            );
                        }
                    }
                }
            }
        });
    }

    /**
     * Resolve a base language for an unlisted regional locale.
     *
     * @param string $locale
     * @return string
     */
    private function resolveBaseLanguage(string $locale): string
    {
        $baseLanguage = explode('-', $locale)[0];

        return array_key_exists($baseLanguage, self::TRANSLATIONS)
            ? $baseLanguage
            : 'en';
    }
}
