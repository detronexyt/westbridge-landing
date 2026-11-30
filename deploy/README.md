# Wdrożenie na home.pl

## Zbudowanie paczki
```
deploy/build.sh DOMENA.pl
```
Powstaje `deploy/westbridge-homepl.zip` z dwoma folderami:

- `public/` wgrywamy do folderu domeny na serwerze (w home.pl zwykle `/public_html` albo folder nazwany jak domena, ustawiony w panelu w zakładce Strony WWW / Domeny).
- `westbridge-private/` wgrywamy **o jeden poziom wyżej** niż folder domeny (obok niego, nie do środka). Tam `config.example.php` zmieniamy na `config.php` i wpisujemy adresy formularza.

Jeśli home.pl nie pozwala na folder poza katalogiem domeny, można wgrać `westbridge-private/` do środka (ma własny `.htaccess` z `Require all denied`) i dopisać w głównym `.htaccess`:
```
SetEnv WBF_PRIVATE_DIR /pełna/ścieżka/do/westbridge-private
```

## Kroki w panelu home.pl
1. Podpiąć domenę pod serwer i wskazać folder strony.
2. Włączyć darmowy certyfikat SSL (Let's Encrypt) dla domeny i www.
3. Ustawić PHP 8.1 lub nowsze.
4. Założyć skrzynkę nadawczą formularza, np. `formularz@domena.pl` (musi istnieć na tym koncie, inaczej poczta może trafiać do spamu). Sprawdzić, że domena ma rekordy SPF i DKIM.
5. Wgrać pliki (Menedżer plików w panelu albo SFTP), uzupełnić `config.php`.
6. Test: wysłać formularz, sprawdzić skrzynkę `contact_to`, wejść na nieistniejący adres (404), http:// i www (przekierowania).

## Formularz (`api/contact.php`)
Wysyła zapytanie przez `mail()` na `contact_to`, z `Reply-To` ustawionym na adres klienta. Ochrona przed spamem: ukryte pole honeypot, minimalny czas wypełnienia 3 s, limit 5 zapytań na godzinę z jednego IP (zapisywany jako hash w `westbridge-private/contact-rate.json`), odporność na wstrzykiwanie nagłówków. Na podglądzie GitHub Pages formularz nie działa (brak PHP) i pokazuje komunikat błędu z prośbą o kontakt mailowy.
