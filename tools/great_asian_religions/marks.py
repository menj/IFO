"""The transliterated words of Part Four with the marks the book prints,
each read from its image on the scan. marks(text) puts them back on every
occurrence, whatever the two OCR readings made of the marks."""
import re, unicodedata

WORDS = """
‘Abbās ‘Abd ‘Abduh Abū Abī A‘dā’ aflaḥa Ahwā’ ākhirah Akhlāq ‘Ālamīn ‘Alī ‘amal amān amīn ‘Amr ‘Anān ‘Anānīs anṣar
‘Aqqād ‘Aqidat Aqṣā ‘Arafāt Ash‘anīs Ash‘arī Ash‘ariyyah ‘Auf ‘Awf ‘Awāna Bābā Balāghah Banū Bāqillānī Baṣrī bay‘ah Bida‘
Ḍalāl Dār Dāwūdī dhimmī Dimuqrāṭiyyah Dīnawarī Dīn Duniā Dustūr Faḍl falāḥ Fārūq Fārūqī Fāṭimah Fazārah Fiṣal fiṭr
Ghassān Ghazzālī Ḥadīd ḥadīth ḥadīths Hajjāj Ḥanīfah Hanīfism ḥanīf Ḥarb Ḥārith Ḥarth Hārūn Ḥasan Ḥayāt Ḥazm Ḥijāz Hishām Ḥudhayfah Ḥujrah
Ḥusayn ‘Ibādah Iblīs Ibrahīm Idrīs Iḥyā’ ijmā‘ ijtihād Ikhwān I‘lām ‘Ilm imām imāmate īmān Injīl ‘iqāl Iqdām irādah ‘Irāk ‘Irfān Irshād
‘Īsā ‘Īsawīs Iṣfahānī Isḥaq Islām Islāmic Islāmics Islāmization islāmize islāmized Isrā’īl Isti’mān Istiḥsān Jamā‘ah jihād Jubbā’ī jumāda Juwaynī
Ka‘bah Kaisī Kalām Kalbī Karīm Kāsim khalīfah Khalīfa Khālid Kharāj Khaṭṭāb Khawḍ Kitāb Kūfī Luma‘ Madīnah Majūs Manāf Manāhil mashī’ah Māwardi
Mudāwāt Muḍar muhājirūn muhādanah Muḥammad Muḥammadans Muḥibbīn Mu’minūn Munqidh Mūsā Mu‘tazilah Muṭṭalib muwāda‘ah Muwāfaqāt Muwaqqi‘īn mu’adhdhin
Naggār Nāmūs Nasafī Niḥal Nihāyat Nufūs Nūḥ Qāsim Qur’ān Qur’ānī Qur’ānic Qur’āniyyah Rabī‘ah Ramaḍān Rānā Rasā’il Rashīd Rawḍat Riḍā Risālat
Ṣafā Ṣāmit ṣawm salāt sādiq sha‘bān shahādah Shāh-Nāmah Shahrastānī Shām sharī‘ah Sharī‘ah Shāṭibī Shī‘ah Shūrā Shu’ūn Sīrat Sufyān Suyūṭī
Tafsīr Talbīs Ṭālib Tamīn tāquīn Tawḥīd tawḥīd Ta’wīl thākurs Tustarī ‘Ulamā’ ‘Ulūm ‘Umar ‘Umdat ummah ‘Urās ‘Urūbah Uṣūl ‘Utbah varṇa Wafā
Walīd Yahūdī Ya‘qūb Yūsuf Zakariyyā zakāt Zarqānī zimmīs ‘aql Raḥman ‘Ala Rāgī Isma‘īl jizyah
""".split()


def fold(w):
    w = ''.join(c for c in unicodedata.normalize('NFD', w) if not unicodedata.combining(c))
    return re.sub(r"[‘’“']", '', w)


MAP = {fold(w).lower(): w for w in WORDS}
Q = '‘’'


def one(m):
    s = m[0]
    tail = ''
    k = fold(s).lower()
    poss = re.search(r"[‘’']s$", s)
    if k not in MAP and poss:
        s, tail = s[:poss.start()], '’s'
        k = fold(s).lower()
    if k not in MAP or k in ('din', 'ala', 'dar', 'amal', 'aman', 'amr', 'awf', 'aws') and s.islower() and not re.search('[āī‘]', s):
        return m[0]
    w = MAP[k]
    f = fold(s)
    if f.isupper() and len(f) > 1:
        w = w.upper()
    else:
        i = next(i for i, c in enumerate(w) if c.isalpha())
        w = w[:i] + (w[i].upper() if f[0].isupper() else w[i].lower()) + w[i + 1:]
    # a closing quotation mark that was read as part of the word
    if s.endswith('’') and not w.endswith(('’', '‘')):
        w += '’'
    return w + tail


def marks(t):
    t = unicodedata.normalize('NFC', t)
    return re.sub(r"[‘’']?[^\W\d_][^\W\d_‘’']*(?:[‘’'][^\W\d_]+)*[‘’']?", one, t)
