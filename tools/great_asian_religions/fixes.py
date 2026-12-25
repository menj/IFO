"""Corrections to the settled draft, made against the page images.

PAGE -> [(as read, as printed)]. Each must be found exactly once on its
page (a leading '*' in the pair's third place replaces every one). An entry
that is a single string replaces the whole page. PRINTED lists the book's
own misspellings, put right on the owner's instruction."""

F = {
329: [('PART FOUR ⟦¦Islām⟧\n§Isma‘īl Rāgī al Fārūqī\n§Introduction\n', ''), ('werld', 'world')],
330: [('⟦Hatter,¦latter,⟧', 'latter,'), ('spokesmen.’', 'spokesmen.[^3]'), ('hood.”4', 'hood.”[^4]'), ('*—īmān—is*', '—*īmān*—is')],
331: [('⟦milen-¦millen-⟧ nium', 'millennium'), ('doubt.5', 'doubt.[^5]'), ('⟦theologies¦theologies®⟧', 'theologies[^6]'), ('⟦spatiotemporal.?¦spatiotemporal.7⟧', 'spatiotemporal.[^7]')],
332: [('⟦¦upon⟧', 'upon'), ('“ = x”', '“ = *x*”'), ('phenomenon 4', 'phenomenon *A*')],
333: [('⟦Vis-à-vis¦Vis-d-vis⟧', 'Vis-à-vis')],
334: [('human !8', 'human![^8]'), ('⟦¦open⟧\n¶with', 'open with')],
335: [('⟦world-affrmative¦world-affirmative⟧', 'world-affirmative'), ('⟦space-¦space:⟧ time', 'space-time'), ('good,”’', 'good,”[^9]')],
336: [('⟦needy.” 10¦needy.”’!9⟧', 'needy.”[^10]'), ('it.!! ““Y our', 'it.[^11] “Your'), ('⟦asserts.1?¦asserts.!?2⟧', 'asserts.[^12]'), ('⟦Godď’s bounty?”¦God’s bounty ?”!3⟧', 'God’s bounty?”[^13]'), ('oppression.” !4', 'oppression.”[^14]'), ('world.”15', 'world.”[^15]'), ('the\n¶object', 'the object')],
337: [('world.16', 'world.[^16]'), ('Islām.he', 'Islām he')],
338: [('⟦reports,!?¦reports,!7⟧', 'reports,[^17]')],
339: [('highest s sense', 'highest sense'), ('⟦ijmāã‘¦ijmā‘⟧', 'ijmā‘')],
340: """assertion itself is indeed a big claim. But it is made under the Islāmic proviso that is also crucial to every sound scholarship, namely, “. . . and God knows better!”
¶[^1]: For details of this unfortunate and long misunderstanding, see Norman Daniels, *Islam and the West: The Making of an Image,* and *Islam, Europe and Empire.*
¶[^2]: Al Fārūqī, I. R., “History of Religions: Its Nature and Significance for Christian Education and the Muslim-Christian Dialogue,” *Numen,* 12, Fasc. 1, 2; (1965), 35–95.
¶[^3]: Notably, Wilfred Cantwell Smith.
¶[^4]: Qur’ān, 2:256; 17:81.
¶[^5]: See the intellectual autobiography of Al Ghazzālī, *Al Munqidh Min al Ḍalāl* (Deliverer from error), tr. by W. Montgomery Watt under the title, *The Faith Practice of Al Ghazzālī.*
¶[^6]: On Immanentism verging on a monophysitic view of the universe as characteristic of ancient Egyptian religion, see John A. Wilson, *The Culture of Ancient Egypt,* pp. 224 ff.; John A. Wilson, “Egypt: The Values of Life,” in H. Frankfort, *et al., Before Philosophy: The Intellectual Adventure of Ancient Man,* pp. 103ff.
¶[^7]: For further detail, see I. R. al Fārūqī, *On Arabism,* vol. I, *‘Urūbah and Religion: A Study of the Fundamental Ideas of Arabism and of Islām as its Highest Moment of Consciousness,* pp. 11 ff., 86–87; al Fārūqī, *Christian Ethics,* pp. 22–23.
¶[^8]: This did not come to pass without struggle. For, like some of the early Christians, the Muslims too—indeed, no less a person than ‘Umar, the second caliphi!—were tempted to deify Muḥammad, to bring their will to eternity to satisfaction in some confusion of his person with the Holy. But their better sense triumphed in Abū Bakr’s declaration to the Muslim congregation assembled to plan the Prophet’s funeral. (See ch. 28, B, 3.) With this, the separation and dual otherness of the transcendent and the actual realms, the creator and the creature, was complete. True, some of the later generations of Muslims were to weave around the prophet’s person many legends tending to confuse this clear separation. Surely, this was a lapse from the ethos and doctrine of the Qur’ān. Nonetheless, no Muslim has known of any Muḥammad who has not kept his feet firmly on earth, of whose humanity and distinction from the deity he was not absolutely convinced.
¶[^9]: The instances in which this expression occurs in the Qur’ān are so many as to obviate any listing of them.
¶[^10]: Qur’ān, 107:1–7.
¶[^11]: *Ibid.,* 2:268.
¶[^12]: *Ibid.,* 2:223.
¶[^13]: *Ibid.,* 7:31.
¶[^14]: *Ibid.,* 7:32–33.
¶[^15]: *Ibid.,* 7:155; 28:77.
¶[^16]: *Ibid.,* 5:57; 9:40; 47:38; 76:27–28.
¶[^17]: *Ibid.,* 33:72.""",
341: [('CHAPTER 26\n§Knowledge\n§O Islām', '¶Islām'), ('⟦Eslām¦Islām⟧', 'Islām'), ('philosophy. O', 'philosophy.')],
342: [('perception.. Would', 'perception. Would'), ('Al *Raḥman*', '*Al Raḥman*')],
343: [('aftẹr', 'after'), ('Al Ash“ari ⟦[d.¦{d.⟧', 'Al Ash‘arī [d.')],
344: [('⟦bell!”¦hell!”⟧', 'hell!”'), ('defini-⟦tion. . . .¦tones⟧', 'definition. . . .'), ('⟦(aqi)¦(‘agq/)⟧', '(‘aql)'), ('⟦religion},¦religion],⟧', 'religion],')],
345: [('CHAPTER 27\n§Religion and\n§O Religions', '¶Religions'), ('Christi-- anity', 'Christianity'), ('Religions\n§falsely', 'falsely'), ('“‘People', '“People'), ('aid. O', 'aid.'), ('⟦ISLÄĀM\n§1¦ISLĀM 1.⟧ Monism i of Religion E as Monism , of Truth', 'ISLĀM\n§1. Monism of Religion as Monism of Truth')],
346: [('⟦kanif¦ḥanīf⟧', 'ḥanīf'), ('⟦is no God but Me. . . .(21:25)¦ise nom Godse Duties Vicar (2 lie.)⟧', 'is no God but Me. . . . (21:25)'), ('⟦Banūŭ¦Bani⟧', 'Banū')],
347: [('iff pride', 'in pride'), ('„and', 'and')],
348: [],
349: [('from -sing', 'from using'), ('“‘Anān', '‘Anān'), ('knows. that', 'knows that'), ('Al *Fiṣal fi al Milalwa al* Ahwā’ wa *al Niḥal,*', '*Al Fiṣal fī al Milal wa al Ahwā’ wa al Niḥal,*'), ('factions], ’ vol.', 'factions], vol.'), ('⟦“ĪĒsawīs,¦‘Īsawīs,⟧', '‘Īsawīs,'), ('⟦Işfahānīi. *. . .¦Iṣfahānī. . . .⟧*', 'Iṣfahānī. . . .'), ('*(Genesis, 7,* ⟦8)¦8).⟧', '*(Genesis,* 7, 8)')],
350: [('⟦period. . . .¦peniodaae⟧', 'period. . . .'), ('⟦caviłat¦cavil at⟧', 'cavil at')],
351: [('⟦theiņ hands¦theirhands⟧', 'their hands'), ('⟦zimmiīs¦zimmīs⟧', 'zimmīs'), ('⟦Kūfī [n.p.],¦Kafi [N.D.],⟧', 'Kūfī [N.D.],'), ('Zaidu-lKaisī', 'Zaidu-l-Kaisī')],
352: [('⟦Nasafīi¦Nasafī⟧', 'Nasafī')],
353: """brought. . . . That is just as the Qur’ān had declared, the *sunnah* (example, life, tradition) corroborated and later history has proved. For, ever since Muḥammad, every claimant of prophecy failed and mankind felt secure in its understanding that there shall henceforth be no more prophets carrying messages from heaven. (‘Abduh, [1849–1905], *Risālat al Tawḥīd* [Epistle on the unity of God], pp. 154–67)""",
354: """¶Muḥammad, son of ‘Abdullah, was of the Quraysh tribe of Makkah. He was illiterate and a man like other men. His character, however, was exemplary, and he was deeply religious. Chosen for prophethood by God, He received the revelations called *al Qur’ān* (Koran, literally, the Reading), through the agency of Gabriel, the angel who appeared and recited the revelations to him. The advent of the revelations did not give Muḥammad any supernatural power or knowledge, the miracle being the ideational content revealed rather than any transformation of its human recipient and carrier. Moreover, Muḥammad had no power to save or to condemn, not even to intercede for those whom he loved. He remained absolutely true to the absolute dictum that all power belongs to God. He preached religion, founded the *ummah,* or universal brotherhood under the moral law, and launched it on its world mission.
¶The Qur’ān is the work of God in His own words. It, as well as its predecessors—*Torah, Evangel,* and so on, which it had superseded inclusively but not exclusively—is the only holy communication revealed to man. It is all that man may know of God, of his will and pattern for man and creation. Its content is inseparable from its Arabic form, which acts as a rock-anchor for its ideational and linguistic meanings. It is the fountainhead of religion, ethics, and law, as well as their final authority. This authority is not mystical or irrational, but rational and critical. It does not coerce, but convinces the mindful reader.
¶The *sunnah* (example, life, tradition) consists of the sayings and deeds of the Prophet, or of the practices of his companions which he had initiated. Its role is that of an exemplification of the Qur’ān, of a clarifiant and specificative commentary thereon. Where it is certain, it is equally authoritative as the Qur’ān.
§A. SCRIPTURAL: MUḤAMMAD, THE QUR’ĀN, THE SUNNAH
§1. Muḥammad, The Prophet
¶Say: O men, I am God’s prophet sent to all of you by God, whose dominion is heaven and earth. . . . (Qur’ān, 7:158) Muḥammad is no relation to any of you; he is the Prophet of God and the last of the prophets . . . a witness, a missionary, and a warner, a caller unto God by his permission and a guiding light . . . a mercy to all mankind. (33:40, 45–46; 21:107) We have revealed to you (Muḥammad) the Book in truth, that you may judge among men by that which God has taught you. . . . (4:105) O Prophet, convey that which has come down to you from your Lord. Unless you have done so, you have not fulfilled your prophethood. . . . (5:67) Say: I am only a warner. . . . I have no transcendental""",
355: """knowledge such as they claim to have disputing among one another. (38:65)
§2. Al Qur’ān: The Revelation
¶It (al Qur’ān) is a revelation from the Lord of the universe, brought down by the faithful spirit (Angel Gabriel) upon thy heart, that you may warn mankind. (26:192–211) Your man (i.e. Muḥammad) had neither erred nor gone astray. Neither is what he says mere conjecture, but a revelation revealed, taught him by one of extreme strength and power (the Angel) who stood poised between heaven and earth, who approached and came as near or nearer than two bows’ length. Then God revealed to His servant what He did. The heart has not forged what it beheld. Would you contend with him as to what he actually saw? . . . His sight has not erred, nor deviated. He has only witnessed some of the great truths of His Lord. (53:2–18) And do not anticipate the revelation of the Qur’ān before it actually comes to you. Rather, say: O God, increase my knowledge. (20:114)
¶This is the Book . . . confirming the already-given revelations. (2:2, 97) For it is He who revealed the *Torah* and the *Evangel* in the past as guidance to the people who now revealed the Qur’ān to supersede them. (3:4) It is a Book whose verses are articulated in Arabic, for a people who reason. (41:3) We have brought down the revelation as an Arabic reading that you may consider . . .; as an Arabic judgment . . . absolutely flawless . . ., that they may become pious. (12:2; 13:37; 39:28) Upon Us devolves the collection of its verses, as well as the establishment of its reading. (75:17) This Book is doubtless. (2:2) It is a clear teaching for mankind, a guidance, and an exhortation to the pious. (3:138) Its truths are articulated by the All-wise and Omniscient. (11:1) It is a glorious Qur’ān, preserved (forever) on the tablet of heaven. . . . Had We brought this Qur’ān down upon a mountain, you would have seen it humbled and cleft asunder. . . . (85:21–22; 59:21) And if there is any doubt regarding what We have revealed to Our servant, try to bring about the like of one of its chapters. . . . But if you fail, then fear the fire. . . . Say: If all men and genii put themselves shoulder to shoulder and mobilize their resources for the invention of a Qur’ān such as this, they will not succeed. (2:23–24; 17:88) This Qur’ān guides to that which is more right and better. It reassures the believers who do the good that their reward will be great. (17:9) Those who hold fast to the Book of God . . . would certainly meet their recompense from God and receive more than His bounty. . . . (35:29–30) And when the Qur’ān is recited, listen carefully and hear, that you may become blessed. (7:204) Follow what has been revealed to you from your Lord and do not follow aught beside Him. (7:3)
§3. Al Sunnah: Concretization and Exemplification of Islām
¶Whoever covenants with you (Muḥammad) has covenanted with God. (48:10) Whoever obeys the Prophet has obeyed God. . . . (4:80) Say: If you love God, then follow me; God will love you and forgive your misdeeds. . . . Say: Obey God and the Prophet. If they turn away, remember that God does not love the unbelievers. (3:31–32) We have sent no prophet but to be obeyed, with God’s permission. (4:64) Whether man or woman, it is not for a believer to do as he pleases, once the matter in question has been decided by God and His Prophet. (33:36) Verily, the Prophet constitutes the model and his conduct the standard for you, if your hope is in God. (33:21)
§B. CIVILIZATIONAL: MUḤAMMAD’S CHARACTER AND HUMANITY; NATURE OF THE QUR’ĀN; AUTHORITY OF THE SUNNAH
§1. Muḥammad’s Person: Among His Followers
¶Muḥammad, God’s Peace and Blessing be upon him! This noble name has been on the lips of countless millions of men. For almost fourteen centuries millions of hearts have palpitated with deep emotion at the""",
356: [('⟦mwadhdhin¦mu’adhdhin⟧', 'mu’adhdhin', '*'), ('*mwadhdhin’s*', '*mu’adhdhin’*s'), ('⟦Abū TȚālib¦Aba Ṭālib⟧', 'Abū Ṭālib'), ('⟦. . .„¦. . .,⟧', '. . .,'), ('*277–78) *', '277–78)')],
357: [('¶The\n', ''), ('*“al sādiq”?*', '“*al sādiq*”'), ('*“al amīn”*', '“*al amīn*”'), ('‘“‘By', '“By'), ('⟦F¦I⟧', 'I', '*'), ('belie you', 'belie *you*')],
358: [('⟦A?¦Al⟧ *Muw', '*Al Muw'), ('⟦Mv‘tazilah¦Mu‘tazilah⟧', 'Mu‘tazilah'), ('Sunnis', 'Sunnīs'), ('Ash“ariyyah', 'Ash‘ariyyah'), ('⟦from.¦from:⟧', 'from'), ('created ?', 'created?'), ('many ?', 'many?')],
359: [('¶The\n', ''), ('is true, we', 'is true,’ we'), ('“scriptured,?', '“scriptured,”'), ('⟦(A1¦(Al⟧', '(Al'), ('⟦‘Illm¦‘Ilm⟧', '‘Ilm'), ('verseora', 'verse or a'), ('‘Ulm', '‘Ulūm')],
360: [('⟦Suyūtți¦Suyiti⟧', 'Suyūṭī'), ('⟦‘Ulam¦‘Ulim⟧', '‘Ulūm'), ('⟦akl¦ahl⟧', 'ahl'), ('\n§⟦a G Caa¦questionable fhadiths⟧ for ⟦T¦their own sake, but in order to keep for posterity all the⟧\n§', ' questionable *ḥadīths* for their own sake, but in order to keep for posterity all the '), ('⟦as:¦as-~⟧', 'as'), ('⟦A‘dā’¦A‘dā’@⟧', 'A‘dā’'), ('⟦Tæ’wil¦Ta’wīl⟧', 'Ta’wīl')],
361: [('CHAPTER 29\n§God\n§O God', '¶God'), ('“wholly-other,?', '“wholly-other,”'), ('Islām. O', 'Islām.')],
362: [('⟦. . . Lord . . . the Creator, the¦ys) aaLordi. thes Creator mile⟧', '. . . Lord . . . the Creator, the')],
363: [("""§All praise belongs to God, Lord of the
¶Universe, The Merciful, the Forgiving, Lord of the Day of Judgment. You alone we worship and You alone we
¶ask for help. Guide us unto the straight path, The path of those whom You have
¶blessed, Not those who incurred Your wrath Nor those who had gone astray. Amen! ⟦(1:1–7)¦(131–7)⟧""", """§All praise belongs to God, Lord of the Universe,
|The Merciful, the Forgiving,
|Lord of the Day of Judgment.
|You alone we worship and You alone we ask for help.
|Guide us unto the straight path,
|The path of those whom You have blessed,
|Not those who incurred Your wrath
|Nor those who had gone astray.
|Amen! (1:1–7)"""), ('⟦(mashřah),¦(mashī’ah),⟧', '(mashī’ah),'), ('⟦¦‘Umdat⟧ ‘ ', ''), ('pp.1–2', 'pp. 1–2')],
364: [('⟦AI Fiqh¦Al Figh⟧', 'Al Fiqh'), ('⟦eternal,¦eternal.⟧', 'eternal.'), ('⟦is.¦is⟧', 'is'), ('impossible ⟦. . .¦.⟧', 'impossible . . .'), ('pur-⟦pose. . . .¦DOSeae as⟧', 'purpose. . . .')],
365: [("Radd* ‘Ala *AhlalZaygh", "Radd ‘Alā Ahl al Zaygh"), ('‘“‘There', '“There')],
366: [('““O', '“O'), ('throne?', 'throne.”'), ('““seek', '“seek'), ('⟦‘Aqgād fd.¦‘Aqqād {d.⟧', '‘Aqqād [d.'), ('*Allah—or* God, *Rabb—or*', '*Allah*—or God, *Rabb*—or'), ('⟦Second¦Second,⟧', 'Second,'), ('con- noting', 'connoting')],
367: [('⟦creatiðn,¦creatién,⟧', 'creation,'), ('⟦Al-¦All-⟧ Hearing', 'All-Hearing'), ('⟦A! Irshād¦Al Irshād⟧', 'Al Irshād')],
368: [('CHAPTER 30\n§Man\n§O In', '¶In'), ('‘“‘ The', '“The'), ('(ṣawm)', '*(ṣawm)*'), ('spacetime', 'space-time'), ('⟦creation, O¦creation. [J⟧', 'creation.')],
}

# Headings, by the page they stand on. '#' lettered, '##' numbered, '###' a., b.
H = {
330: ['# WHAT IS THE ESSENCE OF THIS RELIGION?'],
342: ['# A. SCRIPTURAL: NATURE OF RATIONAL KNOWLEDGE AND ITS RELATION TO MORALITY AND REVELATION', '## 1. Rational Knowledge and the Alternatives to It', '## 2. Rational Knowledge and Morality', '## 3. Rational Knowledge and Revelation'],
343: ['# B. CIVILIZATIONAL: FOR AND AGAINST MAN’S RATIONAL FACULTY', '## 1. Against the Deprecators of Rational Knowledge', '## 2. Reason: Innate Faculty and Primary Foundation'],
345: ['# A. SCRIPTURAL: MONISM AND UNIVERSALISM; MAN’S RELIGIOUS HISTORY AND ITS CULMINATION IN ISLĀM', '## 1. Monism of Religion as Monism of Truth and Value'],
346: ['## 2. Universality of True Religion', '## 3. Man’s Religious History: Two Illustrations', '### a. JUDAISM'],
347: ['### b. CHRISTIANITY'],
348: ['## 4. The Imperishable Revelation: Final Establishment of True Religion', '# B. CIVILIZATIONAL: *RELIGIONSWISSENSCHAFT,* BIBLICAL CRITICISM, AND THE FINAL RETURN TO REASON', '## 1. *Religionswissenschaft:* Ninth–Twelfth Centuries'],
349: ['## 2. Higher Biblical Criticism: Ninth–Twelfth Centuries', '### a. JUDAISM'],
350: ['### b. CHRISTIANITY', '## 3. “People of the Book”: A Category of Inter-religious Coexistence and Dialogue'],
352: ['## 4. The Final Return to Reason and to True Religion'],
354: ['# A. SCRIPTURAL: MUḤAMMAD, THE QUR’ĀN, THE SUNNAH', '## 1. Muḥammad, The Prophet'],
355: ['## 2. Al Qur’ān: The Revelation', '## 3. Al Sunnah: Concretization and Exemplification of Islām', '# B. CIVILIZATIONAL: MUḤAMMAD’S CHARACTER AND HUMANITY; NATURE OF THE QUR’ĀN; AUTHORITY OF THE SUNNAH', '## 1. Muḥammad’s Person: Among His Followers'],
356: ['## 2. Among His Contemporary Enemies and Friends'],
357: ['## 3. Muḥammad: Man, Man, Man and not God'],
358: ['## 4. Al Qur’ān, the Fountainhead Uncreated and External'],
359: ['## 5. The Qur’ānic Disciplines: An Example', '## 6. Al Sunnah: Its Authority and Validity'],
361: ['# A. SCRIPTURAL: DIVINE EXISTENCE; UNITY AND ATTRIBUTES; WORSHIP', '## 1. God: His Transcendent Existence and Unity'],
362: ['## 2. His Attributes'],
363: ['## 3. The Worship of Him', '# B. CIVILIZATIONAL: HUMAN KNOWLEDGE OF GOD', '## 1. God and the Human Knowledge of Him'],
366: ['## 2. The Divine Names and Attributes: God in Perception'],
}

PRINTED = {
334: [],  # “Inasmuchas” is printed so; the word splitter parts it
338: [('requirment', 'requirement')],
339: [('thoughout', 'throughout')],
340: [('caliphi!', 'caliph!')],
348: [('Nilhal', 'Niḥal'), ('sect with acknowledges', 'sect which acknowledges')],
358: [('with out tongues', 'with our tongues')],
366: [('philsophy', 'philosophy')],
368: [('prequisite', 'prerequisite')],
}

F.update({
369: [('⟦“I¦“‘T⟧', '“I'), ('serve Adam', 'serve Ādam'), ('⟦. ,¦..⟧ . We told Adam', '. . . We told Ādam'), ('pride. . . .', 'pride. . . .')],
370: [('Adam then', 'Ādam then'), ('⟦(15;¦(15:⟧ 28–35)', '(15:28–35)'), ('taught Adam', 'taught Ādam'), ('⟦dam,¦Adam,⟧', 'Ādam,'), ('⟦(2:31–33)¦(2:31–33)⟧', '(2:31–33)'), ('⟦‘fsā¦‘Īsā⟧', '‘Īsā'), ('22:3441', '22:34–41'), ('⟦journey,¦Journey,⟧', 'journey,'), ('(salāt)', '(ṣalāt)'), ('spirit, submit yourselves to him. All', 'spirit, submit yourselves to him. All')],
371: [('⟦(i.e.¦(i.e.,⟧', '(i.e.,'), ('⟦#he¦the⟧', 'the'), ('⟦(zakāt).¦(zaka@t).⟧', '(zakāt).'), ('*Fasting* (ṣawm).', '*Fasting (ṣawm).*'), ('⟦better.¦better⟧', 'better'), ('women\n¶. eat', 'women . . . eat'), ('(hajj)', '(ḥajj)'), ('(i.e. Makkah', '(i.e., Makkah'), ('(13: 11)', '(13:11)'), ('(10: 44', '(10:44'), ('⟦. . .¦.⟧ Fulfill', '. . . Fulfill'), ('90-*97)*', '90–97)')],
372: [('better.\ndeed', 'better\ndeed'), ('⟦.¦. . .⟧ Do', '. . . Do'), ('offensive. nick', 'offensive nick'), ('⟦(31 : 17-¦(31: 17—⟧ 18)', '(31:17–18)'), ('those who. . .if', 'those who . . . if')],
373: [('souľ’s', 'soul’s'), ('instinct-realizes', 'instinct realizes')],
374: [('otherwiseignorant', 'otherwise ignorant'), ('man. ⟦. . .¦.⟧', 'man. . . .'), ('myself,  . . ⟦. I¦. . .⟧', 'myself, . . . I'), ('⟦bodies . .¦bodies. . .⟧ .', 'bodies . . .'), ('⟦like’a¦like-a⟧', 'like a'), ('When Í', 'When I')],
375: [('⟦Akhlāq¦Akhlāq⟧', 'Akhlāq'), ('⟦463–479,¦463–479,⟧', '463–479,'), ('Ibn “‘Abbās', 'Ibn ‘Abbās'), ('⟦Rabīřah¦Rabī‘ah⟧', 'Rabī‘ah'), ('asked, ‘What', 'asked, “What'), ('(Al *Muntakhab', '(*Al Muntakhab'), ('⟦303–4)¦303–4)⟧', '303–4)'), ('(salāt)', '(ṣalāt)'), ('‘“‘ And', '“And'), ('*‘The five', '“The five'), ('⟦Zhy@ ‘Ulm¦Ihy@ ‘Ulam⟧', 'Iḥyā’ ‘Ulūm')],
376: [('⟦. . . Cattle,¦. . . cattle,⟧', '. . . cattle,'), ('⟦rotols¦rofols⟧', 'rotols'), ('⟦zakāt¦zakāt⟧', 'zakāt'), ('⟦634-¦634—⟧ 644', '634–644'), ('⟦100-¦100—⟧ 108', '100–108'), ('*Fasting* (ṣawm).', '*Fasting (sawm).*'), ('⟦$.¦5.⟧', '5.'), ('*(bid.,*', '*(Ibid.,*'), ('(hajj)', '(ḥajj)'), ('⟦Aqșṣā¦Aqṣā⟧', 'Aqṣā'), ('*‘Id al', '*‘Īd al')],
377: [('⟦a¦an,⟧', 'an'), ('‘Aş', '‘Āṣ'), ('Abyssin-⟦ians;¦jans;⟧', 'Abyssinians;'), ('explana-⟦tion.¦tion. . .⟧ . . .', 'explanation. . . .'), ('Ja’far', 'Ja‘far'), ('⟦zakāt.* . . .¦zakdt. . . .⟧', 'zakāt.* . . .'), ('⟦peace.”.,..¦peace.” . . .⟧', 'peace.” . . .'), ('⟦‘What¦*‘What⟧', '“What'), ('said, ‘“‘What', 'said, “What'), ('Hishām', 'Ḥishām'), ('⟦a.H.¦A.H.⟧', 'A.H.'), ('⟦T¦I⟧', 'I'), ('to “‘Abbās', 'to ‘Abbās')],
378: [('Ibn\n§⟦a a ERN a an uii¦Rabī‘ah ibn al Ḥarth ibn ‘Abd al Muṭṭalib, the adopted son of Bant Layth tribe, who⟧\n§was', 'Ibn Rabī‘ah ibn al Ḥarth ibn ‘Abd al Muṭṭalib, the adopted son of Banū Layth tribe, who was'), ('(rajab)', '*(rajab)*'), ('⟦Muqar¦Muḍar⟧', 'Muḍar'), ('⟦“I¦“T⟧', '“I'), ('*(bid.,* pp. *275–76)*', '*(Ibid.,* pp. 275–76)'), ('⟦rawakkul¦tawakkul⟧', 'tawakkul'), ('⟦implies, the¦impliest,h e⟧', 'implies the'), ('⟦Muḥammad ibn Abū¦Muhammaidb n Aba⟧', 'Muḥammad ibn Abū'), ('⟦A.H.; 816-¦a.H.; 816—⟧ 899', 'A.H.; 816–899'), ('‘alī the', 'all the'), ('Adam was', 'Ādam was'), ('⟦. . .°¦. . .”⟧ The', '. . .” The')],
379: [('aw *Naqd', 'aw Naqd'), ('Iblīs* aw', 'Iblīs aw'), ('⟦‘Ulamë’¦‘Ulamā’⟧', '‘Ulamā’'), ('th&knowl- edge', 'the knowledge'), ('⟦God).¦God). . .⟧ . ⟦.. Whenacom-¦When acom-⟧ panion', 'God). . . . When a companion'), ('years.  . . ° The', 'years. . . .” The'), ('*(bid.,*', '*(Ibid.,*'), ('God.. He', 'God. He')],
380: [('⟦(AH¦(‘Alī⟧ *Ibn ⟦Abū Ṭālib’s¦Abī Ṭālib’s⟧', '*(‘Alī Ibn Abū Ṭālib’s*'), ('* Nahj', '* *Nahj'), ('⟦148–49)¦148–49)⟧', '148–49)'), ('Abū al Faḍl', 'Abu al Faḍl')],
381: [('CHAPTER 31\n§Society\n§⟦O¦LI⟧ ', '¶'), ('It ‘īsā', 'It is a'), ('⟦member.¦member⟧', 'member'), ('nct', 'not'), ('world. ⟦O¦[J⟧', 'world.'), ('§1. The ⟦¦Ummah⟧ (people ⟦¦and⟧ society k of Islām) ⟦n\n¶Ummah and¦⟧\n¶Its Necessity and Unity', '§1. The Ummah (people and society of Islām): Its Necessity and Unity')],
382: [('(24: 55)', '(24:55)'), ('God ?', 'God?'), ('him. . .and', 'him . . . and'), ('su-⟦mame? ©: 0) ©¦preme? (9:39–40) O⟧', 'supreme? (9:39–40) O'), ('Prop het', 'Prophet'),
 ('⟦¦perverse are those who⟧\n¶do ⟦¦not fight⟧ for ⟦A Ga jans voo, M kai\n¶ODELE VINE MEES S eE¦God’s cause when helpless Muslim men,⟧ women, and children ⟦m¦in⟧', 'perverse are those who do not fight for God’s cause when helpless Muslim men, women, and children in'),
 ('⟦H ranny¦tyranny⟧', 'tyranny'), ('⟦78S¦angels⟧', 'angels'),
 ('⟦Grenn, Wirereiore WEIERYON¦them, “‘Wherefore were you⟧ miserable and hear ⟦i¦their answer,⟧ We\n¶answer, were', 'them, “Wherefore were you miserable” and hear their answer, “We were'),
 ('you ? Was there no other city ⟦¦to⟧\n¶which ⟦be Sii¦you⟧ could have migrated ⟦TUNG\n¶anpErSI Suna eriimelyran Eo an¦rather than persist under the tyrant’s yoke? Your abode⟧\n¶shall be the fire!” ⟦¦Only⟧ the truly ⟦E M “e P’ess¦helpless⟧ men, women, and ⟦chi dren¦children⟧ shall ⟦Sa¦escape⟧', 'you? Was there no other city to which you could have migrated rather than persist under the tyrant’s yoke? Your abode shall be the fire!” Only the truly helpless men, women, and children shall escape'),
 ('who\n¶⟦a¦protected and helped them⟧ may ⟦¦be⟧ taken ⟦Bee ji N\n¶T C¦into one another’s confidence.⟧ Those who ⟦E N a 0Heved¦believed⟧ but did not emigrate may not, un-\n¶⟦ae, -- .¦less they emigrate. . . .⟧ Do ⟦¦not take⟧ any of ⟦i na im nota\n¶e¦the⟧', 'who protected and helped them may be taken into one another’s confidence. Those who believed but did not emigrate may not, unless they emigrate. . . . Do not take any of the'),
 ('⟦affec umg¦affecting⟧', 'affecting'), ('⟦metes, i¦notice, it⟧', 'notice, it'), ('⟦“i¦it⟧', 'it'), ('⟦¦another, and⟧\n¶spend', 'another, and spend'), ('⟦ayer, fpa &®Ped o¦gained of⟧', 'gained of'), ('⟦(Shūrā) i¦(Shira)⟧', '(Shūrā)'), ('*(5:57)*', '(5:57)')],
383: [('*Woe*', 'Woe'), ('to\n¶⟦i i T teal, erea Mome , A Ta\n¶’ - 2 ©¦associate aught with God, never to steal, to commit adultery, to kill their offspring, to⟧', 'to associate aught with God, never to steal, to commit adultery, to kill their offspring, to'), ('We* shall', 'We shall'), ('per-⟦Sscuton ir¦secution for⟧ My ⟦saa, ior\n¶* cog a¦sake, for fighting and⟧ dying for ⟦Me.¦Me. . .⟧ . . .', 'persecution for My sake, for fighting and dying for Me. . . .'),
 ('male ⟦an\n§Eal lga GH a ae W ’ EmOGNTo *WO7* SEE Sg 8000, PFO-¦and female believers are guardians of one » another; they shall enjoin the good, pro-⟧ hibit', 'male and female believers are guardians of one another; they shall enjoin the good, prohibit'),
 ('Prophet. . . .and', 'Prophet. . . . and'), ('titles. . . .(To', 'titles. . . . (To'), ('⟦Ayod Met wina ke fods son (OT)¦Avoid that which he forbids you. (59:7)⟧', 'Avoid that which he forbids you. (59:7)'), ('⟦an d eri\n¶-a üo ileto., En” me ESN) Whose¦and we obey.” Those are the felicitous. (24:51) Whoever⟧', 'and we obey.” Those are the felicitous. (24:51) Whoever'), ('⟦bis¦his⟧', 'his'), ('*(22:77)*', '(22:77)')],
384: [('⟦(9:23–4)¦(9:23–4)⟧', '(9:23–4)'), ('⟦evil’deed,¦evil:deed,⟧', 'evil deed,'), ('⟦another.¦another⟧', 'another'), ('⟦THIs-WORLDLINESS¦THIS-WORLDLINESS⟧', 'THIS-WORLDLINESS'), ('⟦(6:151–52)¦(6:151–52)⟧', '(6:151–52)'), ('to, your', 'to your')],
385: [('thẹy', 'they'), ('⟦-¦’⟧ ', ''), ('⟦(i.e,¦(i.e.,⟧', '(i.e.,'), ('(2: 229)', '(2:229)')],
386: [('⟦(23: 1–4)¦(23:1–4)⟧', '(23:1–4)'), ('religion ?', 'religion?'), ('*Woe*', 'Woe'), ('The ⟦i¦Rendering⟧ of Justice: The Absolute\n¶Rendering The\n¶Scale', 'The Rendering of Justice: The Absolute Scale')],
387: [('⟦clearly¦Clearly⟧', 'clearly'), ('*(2:257;* ⟦88:21–6)¦88:21–6)⟧ `', '(2:257; 88:21–6)'), ('⟦¦men on⟧ earth would\n¶men on have', 'men on earth would have'), ('⟦3 : 64)¦(3:64)⟧', '(3:64)'), ('⟦Of¦of⟧', 'of'), ('all. God’s', 'all God’s')],
388: [('ánd', 'and'), ('⟦“believers ™)¦“believers’?)⟧', '“believers”)'), ('‘Awf. . .', '‘Awf . . .'), ('avenge. in', 'avenge in'), ('satisfied ,', 'satisfied,'), ('Islāmic faith', 'Islamic faith')],
389: [('⟦thẹ¦the,⟧', 'the'), ('*Aws*', 'Aws'), ('vol.2', 'vol. 2'), ('2. The Model Ruler a. ABŪ BAKR (10–12 A.H. ; 632–634)', '2. The Model Ruler\n§a. ABŪ BAKR (10–12 A.H.; 632–634)'), ('you. . .”', 'you . . .”'), ('*(Ibid,*', '*(Ibid.,*'), ('⟦bÞ. ‘Umar¦b. ‘UMAR⟧', 'b. ‘UMAR'), ('⟦“T¦‘“*T⟧', '“I')],
390: [('⟦I¦IT⟧', 'I'), ('fromasking', 'from asking'), ('⟦A? Fārūq¦A/ Fardq⟧', 'Al Fārūq'), ('injustice ”', 'injustice”'), ('⟦N aL RasHip i¦AL RASHĪD⟧ (169–193 *⟦786-*\n¶a.H.;¦A.H.; 786—-⟧\n¶809)', 'AL RASHĪD (169–193 A.H.; 786–809)'), ('thẹ', 'the')],
391: [('moment, When', 'moment, when'), ('⟦him—said,¦him—-said,⟧', 'him—said,')],
392: [('to’ Him', 'to Him'), ('tọ', 'to'), ('⟦Kirāb¦Kitāb⟧', 'Kitāb'), ('⟦“That¦*‘That⟧', '“That')],
393: [('lineáģe', 'lineage'), ('O ‘Abbās', 'O ‘Abbas'), ('⟦Fāțtimah,¦Fāṭimah,⟧', 'Fāṭimah,'), ('⟦“Seek¦**Seek⟧', '“Seek'), ('⟦Æl¦Al⟧', 'Al'), ('⟦Isiām¦Islām⟧', 'Islām'), ('⟦41–47)¦41–47)⟧', '41–47)'), ('| God', 'God'), ('⟦reach,”¦reach.”⟧', 'reach.”'), ('⟦Islāmic¦Islāmic⟧', 'Islāmic')],
394: [('thereisno', 'there is no'), ('kingdom, ]', 'kingdom,]'), ('⟦(Zbid.,¦(/bid.,⟧', '(Ibid.,'), ('⟦imām¦imām⟧', 'imām'), ('⟦¿māmate¦imāmate⟧', 'imāmate')],
395: [('Ş$āmit', 'Ṣāmit'), ('⟦sĦall¦sHall⟧', 'shall'), ('⟦civil.¦civil. . .⟧ . . .', 'civil. . . .'), ('⟦Islām”;¦Islām”;⟧', 'Islām”;'), ('⟦worthiest.¦worthiest⟧', 'worthiest'), ('*imām* , must', '*imām* must'), ('⟦Shītah¦Shī‘ah⟧', 'Shī‘ah'), ('Sunnis', 'Sunnīs'), ('*imām- ate*', '*imāmate*'), ('ummah.* . . .To', 'ummah.* . . . To'), ('⟦/mām¦imām⟧', 'imām'), ('⟦(Zbid.,¦(Jbid.,⟧', '(Ibid.,'), ('⟦Isiām¦Islām⟧', 'Islām')],
396: [('“‘If two', '“If two'), ('⟦Islām¦Islām⟧', 'Islām'), ('*“‘* Fulfill', '“Fulfill'), ('‘“‘You', '“You'), ('⟦clearly¦Clearly⟧', 'clearly'), ('⟦31:22)¦31222)⟧', '31:22)'), ('‘“‘the', '“the'), ('⟦“¦*‘⟧ God', '“God'), ('. . . .If', '. . . . If')],
397: [('⟦ever.¦ever⟧', 'ever'), ('⟦Islām¦Islām⟧', 'Islām', '*'), ('⟦Qur’ān¦Qur’ān⟧', 'Qur’ān'), ('“‘to', '“to'), ('ifina', 'if in a'), ('Islām : ack', 'Islām ack'), ('⟦Tights¦rights⟧', 'rights'), ('⟦Tsti’mān¦Isti’mān⟧', 'Isti’mān'), ('*(bid.,*', '*(Ibid.,*'), ('⟦Islāmic¦Islāmic⟧', 'Islāmic')],
398: [('⟦Al Fārūq¦A/ Fariigq⟧', 'Al Fārūq'), ('⟦Ghħhassān,¦Ghassān,⟧', 'Ghassān,'), ('⟦the.king¦the king⟧', 'the king')],
399: [('‘Aş', '‘Āṣ'), ('Štruck', 'struck'), ('of , social', 'of social'), ('“‘rare”', '“rare”'), ('wóuld', 'would'), ('⟦Ail¦All⟧', 'All'), ('⟦1388–44)¦138–44)⟧', '138–44)')],
})
F[358].append(('Islāmic law', 'Islamic law'))
F[361].append(('Islāmic theology', 'Islamic theology'))
F[363].append(('(‘Alī,', '(Alī,'))
F[368].append(('(hajj)', '(ḥajj)'))
# “the Lord of the Quraysh” etc. stand as printed.

H.update({
369: ['# A. SCRIPTURAL: MAN’S PERFECTED NATURE AND COSMIC STATUS; THE ISLĀMIC IMPERATIVE', '## 1. Man: God’s Vicegerent on Earth', '## 2. His Perfected Nature', '## 3. His Cosmic Status'],
370: ['## 4. The Islāmic Imperative', '### a. THE FIVE PILLARS OR THE INSTITUTIONALIZED MINIMUM'],
371: ['### b. MORAL FREEDOM AND RESPONSIBILITY', '### c. ETHICAL STRIVING'],
372: ['# B. CIVILIZATIONAL: ISLĀMIC VALUES, WORLDLINESS, AND OTHERWORLDLINESS; ISLĀMIC FELICITY', '## 1. Morality as the Meaning of Human Existence'],
373: ['## 2. Man as Carrier, as Material, and as Theater of Value Realization'],
375: ['## 3. Conditions and Props of Felicity'],
377: ['## 4. The New Order'],
378: ['## 5. Otherworldliness: A Satanic Deception'],
379: ['## 6. “Better Than the Worship of Sixty Years”', '## 7. The Great Muslim'],
381: ['# A. SCRIPTURAL: NECESSITY, UNITY, AND STRUCTURE OF THE UMMAH, OF THE FAMILY; NATURE OF SOCIAL JUSTICE AND WORLD ORDER', '## 1. The Ummah (people and society of Islām): Its Necessity and Unity'],
382: ['## 2. Its Constitution', '### a. MUSLIM SOVEREIGNTY', '### b. CONSULTATION (Shūrā)'],
383: ['### c. EQUALITY AND UNIVERSALITY', '### d. ORDER AND DISCIPLINE', '### e. COMMANDERY OF THE GOOD AND FORBIDDANCE OF EVIL'],
384: ['### f. COOPERATION', '### g. THIS-WORLDLINESS OF THE HEALTHY-MINDED', '## 3. The Islāmic Family: Its Structure and Ethic'],
386: ['## 4. Social Justice: The Sharing of Wealth *(Zakāt)*', '## 5. The Rendering of Justice: The Absolute Scale, Forgiveness, and Charity'],
387: ['## 6. The World Order: The Universal Call to Reason and Felicity'],
388: ['# B. CIVILIZATIONAL: THE MODEL STATE AND RULER; ISLĀMIC DEMOCRACY AND LAW OF NATIONS', '## 1. The Covenant of Madīnah: Constitution of the Universal State'],
389: ['## 2. The Model Ruler', '### a. ABŪ BAKR (10–12 A.H.; 632–634)', '### b. ‘UMAR IBN AL KHAṬṬĀB (12–22 A.H.; 634–644)'],
390: ['### c. HĀRŪN AL RASHĪD (169–193 A.H.; 786–809)'],
392: ['## 3. Islāmic Democracy'],
393: ['## 4. The Islāmic State: Replica and Subordinate of the Cosmic State'],
394: ['## 5. The Caliph and His Office'],
395: ['## 6. Islāmic Breakthrough in the Law of Nations'],
396: ['## 7. Holy War: Collapse of Peaceful Communication'],
397: ['## 8. Islām: A Synthesis of Realism and Idealism'],
})

PRINTED.update({
352: [('al Havāt', 'al Ḥayāt')],
360: [('kolām', 'kalām')],
374: [('Ikwān', 'Ikhwān')],
377: [],
378: [('chastize', 'chastise')],
382: [('felicituous', 'felicitous')],
387: [('Muhammmad', 'Muḥammad')],
392: [('in feat of', 'in fear of')],
397: [('agression', 'aggression'), ('authorities fo that', 'authorities of that')],
398: [('inadverently', 'inadvertently')],
399: [('hardshipladen', 'hardship-laden')],
})

F.setdefault(348, []).append(('*RELIGIONS-*\n¶*WISSENSCHAFT,*', '*RELIGIONSWISSENSCHAFT,*'))
F[349].append(('Ninth-\n¶Twelfth Centuries a. JUDAISM', 'Ninth–Twelfth Centuries\n§a. JUDAISM'))
F[350] += [('⟦Book™”:¦Book”:⟧', 'Book”:'), ('⟦satisfied. . . .¦satisfied, .-.⟧', 'satisfied. . . .')]
F[348].append(('⟦materialists. ~ .¦materialists. . .⟧ .', 'materialists. . . .'))
F[346].append(('Man’s Religious Ea History: . Two\n¶Illustrations a. JUDAISM', 'Man’s Religious History: Two Illustrations\n§a. JUDAISM'))
F[356] += [('⟦¦Among⟧ His , Contemporary Enemies , and\n¶Among\n¶Friends', 'Among His Contemporary Enemies and Friends'), ]
F[360].append(('a⟧', 'a⟧')) if False else None
F[370] += [('THE Five PILLARS OR THE ÎNSTITUTION-\n¶ALIZED MINIMUM', 'THE FIVE PILLARS OR THE INSTITUTIONALIZED MINIMUM'), ('Islāmic E Imperative , a.', 'Islāmic Imperative\n§a.')]
F[382].append(('Its Constitution a.', 'Its Constitution\n§a.'))

F[329] += [('⟦“scientific”¦*scientific’”’⟧', '“scientific”')]
F[340] = F[340]
F[345] += [('⟦“People¦“*People⟧', '“People')]

# what the pairs above leave half settled
LATE = [('⟦2¦2.⟧ Rational', '2. Rational'), ('⟦pp. 1–2)¦pp.\\1–2)⟧', 'pp. 1–2)'), ('⟦throne.”¦throne’⟧', 'throne”'), ('⟦“scientific”¦*scientific’”’⟧', '“scientific”'), ('⟦Islām he¦Islām-he⟧', 'Islām he'), ('⟦prophets and¦prophets.and⟧', 'prophets and'),
        ('⟦(i.e.¦(i.e.,⟧', '(i.e.,'), ('⟦and¦and⟧', 'and'), ('Qur’ānīi fi ⟦Shwüūn¦Shwiin⟧', 'Qur’ānī fī Shu’ūn'),
        ('consensus ⟦. . .¦. .⟧', 'consensus . . .'), ('⟦path?”. . .¦path?”.⟧', 'path?” . . .'), ('⟦throne”¦throne’⟧', 'throne”'),
        ('⟦pp.1–2)¦pp.\\1–2)⟧', 'pp. 1–2)'), ('⟦(salāt)¦(sal/at)⟧', '(salāt)')]

# repairs made on the finished chapters
FINAL = [('Muhammad', 'Muḥammad'), ('that\n\nupon is, but', 'that is, but'), ('upon *mān.*', 'upon *īmān.*'), ('deepen his *mān*', 'deepen his *īmān*'),
         ('*AI Islām', '*Al Islām'), ('“ *Al', '“*Al'), ('and’its', 'and its'), ('*A*A as', '*A* as'), ('association *(shirk*)', 'association (*shirk*)'), ('“ = *x*”', '“= *x*”'),
         ('so ‘īsā matter', 'so is a matter'), ('analysis,it', 'analysis, it'), ('jest-fully', 'jestfully'), ('*Evangels were*', '*Evangels* were'), ('in Jesus time', 'in Jesus’ time'), ('Its* Own *Historians', 'Its Own Historians'), ('*mu’adhdhin’*s', '*mu’adhdhin*’s'), ('*sunnah—*', '*sunnah*—'), ('*Sunnah]*', '*Sunnah*]'), ('*(‘Alī Ibn Abū Ṭālib*’s', '(*‘Alī Ibn Abū Ṭālib’s*'), ('‘amal,”*', '‘amal*,”'), ('Hisequalor', 'His equal or'), ('thereisno', 'there is no'),
         ('prayerim-plies', 'prayer implies'), ('itisto', 'it is to'), ('never said *? (Jbid.*', 'never said? (*Ibid.*'), ('*As* a being', 'As a being'),
         ('*As* it is', 'As it is'), ('a.H.', 'A.H.'), ('(*Ibid*, vol', '(*Ibid.*, vol'),
         ('fora set', 'for a set'), ('fora responsible', 'for a responsible'), ('Abū Ṭālib’s* *Nahj', 'Abū Ṭālib’s Nahj'),
         ('certainty —*īmān*', 'certainty—*īmān*')]
