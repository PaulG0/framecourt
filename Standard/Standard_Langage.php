<?php
namespace Standard;


class Standard_Langage
{
   static private  $monthsByLanguage = [
            'en' => [
                'January', 'February', 'March', 'April', 'May', 'June', 
                'July', 'August', 'September', 'October', 'November', 'December'
            ],
            'fr' => [
                'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 
                'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'
            ],
            'es' => [
                'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 
                'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
            ],
            'de' => [
                'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 
                'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'
            ],
            'it' => [
                'Gennaio', 'Febbraio', 'Marzo', 'Aprile', 'Maggio', 'Giugno', 
                'Luglio', 'Agosto', 'Settembre', 'Ottobre', 'Novembre', 'Dicembre'
            ],
            'pt' => [
                'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 
                'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'
            ],
            'ru' => [
                'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 
                'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'
            ],
            'zh' => [
                '一月', '二月', '三月', '四月', '五月', '六月', 
                '七月', '八月', '九月', '十月', '十一月', '十二月'
            ],
            'ja' => [
                '1月', '2月', '3月', '4月', '5月', '6月', 
                '7月', '8月', '9月', '10月', '11月', '12月'
            ],
            'ar' => [
                'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 
                'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'
            ]
        ];

    static private $daysOfWeekByLanguage = [
        'en' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
        'fr' => ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'],
        'es' => ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'],
        'de' => ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'],
        'it' => ['Domenica', 'Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato'],
        'pt' => ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'],
        'ru' => ['Воскресенье', 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота'],
        'zh' => ['星期日', '星期一', '星期二', '星期三', '星期四', '星期五', '星期六'],
        'ja' => ['日曜日', '月曜日', '火曜日', '水曜日', '木曜日', '金曜日', '土曜日'],
        'ar' => ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت']
        ];


    static private   $language = [
        'en' => 'en_US',
        'fr' => 'fr_FR',
        'es' => 'es_ES',
        'de' => 'de_DE',
        'it' => 'it_IT',
        'pt' => 'pt_PT',
        'ru' => 'ru_RU',
        'zh' => 'zh_CN',
        'ja' => 'ja_JP',
        'ar' => 'ar_SA',
        ];

    static private $buttonTranslations = [
        'en' => [
            'submit' => 'Submit',
            'cancel' => 'Cancel',
            'delete' => 'Delete',
            'update' => 'Update',
            'edit' => 'Edit',
            'view' => 'View',
            'save' => 'Save',
            'close' => 'Close',
            'search' => 'Search',
            'login' => 'Login',
            'logout' => 'Logout',
            'register' => 'Register'
        ],
        'fr' => [
            'submit' => 'Soumettre',
            'cancel' => 'Annuler',
            'delete' => 'Supprimer',
            'update' => 'Mettre à jour',
            'edit' => 'Éditer',
            'view' => 'Voir',
            'save' => 'Enregistrer',
            'close' => 'Fermer',
            'search' => 'Rechercher',
            'login' => 'Connexion',
            'logout' => 'Déconnexion',
            'register' => 'S\'inscrire'
        ],
        'es' => [
            'submit' => 'Enviar',
            'cancel' => 'Cancelar',
            'delete' => 'Eliminar',
            'update' => 'Actualizar',
            'edit' => 'Editar',
            'view' => 'Ver',
            'save' => 'Guardar',
            'close' => 'Cerrar',
            'search' => 'Buscar',
            'login' => 'Iniciar sesión',
            'logout' => 'Cerrar sesión',
            'register' => 'Registrarse'
        ],
        'de' => [
            'submit' => 'Absenden',
            'cancel' => 'Abbrechen',
            'delete' => 'Löschen',
            'update' => 'Aktualisieren',
            'edit' => 'Bearbeiten',
            'view' => 'Ansehen',
            'save' => 'Speichern',
            'close' => 'Schließen',
            'search' => 'Suchen',
            'login' => 'Einloggen',
            'logout' => 'Ausloggen',
            'register' => 'Registrieren'
        ],
        'it' => [
            'submit' => 'Invia',
            'cancel' => 'Annulla',
            'delete' => 'Elimina',
            'update' => 'Aggiorna',
            'edit' => 'Modifica',
            'view' => 'Visualizza',
            'save' => 'Salva',
            'close' => 'Chiudi',
            'search' => 'Cerca',
            'login' => 'Accedi',
            'logout' => 'Disconnetti',
            'register' => 'Registrati'
        ],
        'pt' => [
            'submit' => 'Enviar',
            'cancel' => 'Cancelar',
            'delete' => 'Excluir',
            'update' => 'Atualizar',
            'edit' => 'Editar',
            'view' => 'Ver',
            'save' => 'Salvar',
            'close' => 'Fechar',
            'search' => 'Pesquisar',
            'login' => 'Entrar',
            'logout' => 'Sair',
            'register' => 'Registrar'
        ],
        'ru' => [
            'submit' => 'Отправить',
            'cancel' => 'Отмена',
            'delete' => 'Удалить',
            'update' => 'Обновить',
            'edit' => 'Редактировать',
            'view' => 'Просмотр',
            'save' => 'Сохранить',
            'close' => 'Закрыть',
            'search' => 'Поиск',
            'login' => 'Войти',
            'logout' => 'Выйти',
            'register' => 'Регистрация'
        ],
        'zh' => [
            'submit' => '提交',
            'cancel' => '取消',
            'delete' => '删除',
            'update' => '更新',
            'edit' => '编辑',
            'view' => '查看',
            'save' => '保存',
            'close' => '关闭',
            'search' => '搜索',
            'login' => '登录',
            'logout' => '登出',
            'register' => '注册'
        ],
        'ja' => [
            'submit' => '送信',
            'cancel' => 'キャンセル',
            'delete' => '削除',
            'update' => '更新',
            'edit' => '編集',
            'view' => '表示',
            'save' => '保存',
            'close' => '閉じる',
            'search' => '検索',
            'login' => 'ログイン',
            'logout' => 'ログアウト',
            'register' => '登録'
        ],
        'ar' => [
            'submit' => 'إرسال',
            'cancel' => 'إلغاء',
            'delete' => 'حذف',
            'update' => 'تحديث',
            'edit' => 'تعديل',
            'view' => 'عرض',
            'save' => 'حفظ',
            'close' => 'إغلاق',
            'search' => 'بحث',
            'login' => 'تسجيل الدخول',
            'logout' => 'تسجيل الخروج',
            'register' => 'تسجيل'
        ],];
    
    
    static private $weatherName =[
        'en' => [
            'sunny' => 'Sunny',
            'cloudy' => 'Cloudy',
            'rainy' => 'Rainy',
            'stormy' => 'Stormy',
            'snowy' => 'Snowy',
            'windy' => 'Windy',
            'foggy' => 'Foggy',
            'freezing' => 'Freezing',
            'hot' => 'Hot',
            'cold' => 'Cold',
        ],
        'fr' => [
            'sunny' => 'Ensoleillé',
            'cloudy' => 'Nuageux',
            'rainy' => 'Pluvieux',
            'stormy' => 'Orageux',
            'snowy' => 'Neigeux',
            'windy' => 'Venteux',
            'foggy' => 'Brumeux',
            'freezing' => 'Glacial',
            'hot' => 'Chaud',
            'cold' => 'Froid',
        ],
        'es' => [
            'sunny' => 'Soleado',
            'cloudy' => 'Nublado',
            'rainy' => 'Lluvioso',
            'stormy' => 'Tormentoso',
            'snowy' => 'Nevado',
            'windy' => 'Ventoso',
            'foggy' => 'Niebla',
            'freezing' => 'Helado',
            'hot' => 'Caluroso',
            'cold' => 'Frío',
        ],
        'de' => [
            'sunny' => 'Sonnig',
            'cloudy' => 'Bewölkt',
            'rainy' => 'Regnerisch',
            'stormy' => 'Stürmisch',
            'snowy' => 'Schneereich',
            'windy' => 'Windig',
            'foggy' => 'Nebelig',
            'freezing' => 'Eisig',
            'hot' => 'Heiß',
            'cold' => 'Kalt',
        ],
        'it' => [
            'sunny' => 'Soleggiato',
            'cloudy' => 'Nuvoloso',
            'rainy' => 'Piovoso',
            'stormy' => 'Temporalesco',
            'snowy' => 'Nevischio',
            'windy' => 'Ventoso',
            'foggy' => 'Nebbioso',
            'freezing' => 'Gelido',
            'hot' => 'Caldo',
            'cold' => 'Freddo',
        ],
        'pt' => [
            'sunny' => 'Ensolarado',
            'cloudy' => 'Nublado',
            'rainy' => 'Chuvoso',
            'stormy' => 'Tempestuoso',
            'snowy' => 'Nevado',
            'windy' => 'Vento',
            'foggy' => 'Neblina',
            'freezing' => 'Congelante',
            'hot' => 'Quente',
            'cold' => 'Frio',
        ],
        'ru' => [
            'sunny' => 'Солнечно',
            'cloudy' => 'Облачно',
            'rainy' => 'Дождливо',
            'stormy' => 'Грозовой',
            'snowy' => 'Снежно',
            'windy' => 'Ветрено',
            'foggy' => 'Туманно',
            'freezing' => 'Морозно',
            'hot' => 'Жарко',
            'cold' => 'Холодно',
        ],
        'zh' => [
            'sunny' => '晴天',
            'cloudy' => '多云',
            'rainy' => '下雨',
            'stormy' => '暴风雨',
            'snowy' => '下雪',
            'windy' => '有风',
            'foggy' => '有雾',
            'freezing' => '严寒',
            'hot' => '炎热',
            'cold' => '寒冷',
        ],
        'ja' => [
            'sunny' => '晴れ',
            'cloudy' => '曇り',
            'rainy' => '雨',
            'stormy' => '嵐',
            'snowy' => '雪',
            'windy' => '風',
            'foggy' => '霧',
            'freezing' => '氷点下',
            'hot' => '暑い',
            'cold' => '寒い',
        ],
        'ar' => [
            'sunny' => 'مشمس',
            'cloudy' => 'غائم',
            'rainy' => 'ممطر',
            'stormy' => 'عاصف',
            'snowy' => 'مثلج',
            'windy' => 'عاصف',
            'foggy' => 'ضبابي',
            'freezing' => 'بارد جداً',
            'hot' => 'حار',
            'cold' => 'بارد',
        ],];

    static private $timeName = [
        'en' => [
            'second' => 'Second',
            'minute' => 'Minute',
            'hour' => 'Hour',
            'day' => 'Day',
            'week' => 'Week',
            'month' => 'Month',
            'year' => 'Year',
            'millisecond' => 'Millisecond',
            'microsecond' => 'Microsecond',
            'nanosecond' => 'Nanosecond'
        ],
        'fr' => [
            'second' => 'Seconde',
            'minute' => 'Minute',
            'hour' => 'Heure',
            'day' => 'Jour',
            'week' => 'Semaine',
            'month' => 'Mois',
            'year' => 'Année',
            'millisecond' => 'Milliseconde',
            'microsecond' => 'Microseconde',
            'nanosecond' => 'Nanoseconde'
        ],
        'es' => [
            'second' => 'Segundo',
            'minute' => 'Minuto',
            'hour' => 'Hora',
            'day' => 'Día',
            'week' => 'Semana',
            'month' => 'Mes',
            'year' => 'Año',
            'millisecond' => 'Milisegundo',
            'microsecond' => 'Microsegundo',
            'nanosecond' => 'Nanosegundo'
        ],
        'de' => [
            'second' => 'Sekunde',
            'minute' => 'Minute',
            'hour' => 'Stunde',
            'day' => 'Tag',
            'week' => 'Woche',
            'month' => 'Monat',
            'year' => 'Jahr',
            'millisecond' => 'Millisekunde',
            'microsecond' => 'Mikrosekunde',
            'nanosecond' => 'Nanosekunde'
        ],
        'it' => [
            'second' => 'Secondo',
            'minute' => 'Minuto',
            'hour' => 'Ora',
            'day' => 'Giorno',
            'week' => 'Settimana',
            'month' => 'Mese',
            'year' => 'Anno',
            'millisecond' => 'Millisecondo',
            'microsecond' => 'Microsecondo',
            'nanosecond' => 'Nanosecondo'
        ],
        'pt' => [
            'second' => 'Segundo',
            'minute' => 'Minuto',
            'hour' => 'Hora',
            'day' => 'Dia',
            'week' => 'Semana',
            'month' => 'Mês',
            'year' => 'Ano',
            'millisecond' => 'Milissegundo',
            'microsecond' => 'Microssegundo',
            'nanosecond' => 'Nanosegundo'
        ],
        'ru' => [
            'second' => 'Секунда',
            'minute' => 'Минута',
            'hour' => 'Час',
            'day' => 'День',
            'week' => 'Неделя',
            'month' => 'Месяц',
            'year' => 'Год',
            'millisecond' => 'Миллисекунда',
            'microsecond' => 'Микросекунда',
            'nanosecond' => 'Наносекунда'
        ],
        'zh' => [
            'second' => '秒',
            'minute' => '分钟',
            'hour' => '小时',
            'day' => '天',
            'week' => '周',
            'month' => '月',
            'year' => '年',
            'millisecond' => '毫秒',
            'microsecond' => '微秒',
            'nanosecond' => '纳秒'
        ],
        'ja' => [
            'second' => '秒',
            'minute' => '分',
            'hour' => '時間',
            'day' => '日',
            'week' => '週',
            'month' => '月',
            'year' => '年',
            'millisecond' => 'ミリ秒',
            'microsecond' => 'マイクロ秒',
            'nanosecond' => 'ナノ秒'
        ],
        'ar' => [
            'second' => 'ثانية',
            'minute' => 'دقيقة',
            'hour' => 'ساعة',
            'day' => 'يوم',
            'week' => 'أسبوع',
            'month' => 'شهر',
            'year' => 'سنة',
            'millisecond' => 'ميلي ثانية',
            'microsecond' => 'ميكرو ثانية',
            'nanosecond' => 'نانو ثانية'
        ],];




    public static function getMonth(Int $month, String $lang="fr") : String{
        $month--;
        return self::$monthsByLanguage[$lang][$month];}
    public static function getWeek(Int $Week, String $lang="fr") : String{
        $Week--;
        return self::$daysOfWeekByLanguage[$lang][$Week];}
    public static function getBoutonName(String $name,String $lang="fr") : String{
        return self::$buttonTranslations[$lang][$name];}
    public static function getTimeName(String $name,String $lang="fr") : String{
        return self::$timeName[$lang][$name];}
    public static function getWeatherName(String $name,String $lang="fr") : String{
        return self::$weatherName[$lang][$name];}
    
}