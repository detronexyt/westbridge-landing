# Westbridge Finance, wb-finance.pl

Strona na hostingu home.pl. Repo to dokładnie to, co leży na serwerze, bez kroku budowania.

- `public/` to zawartość folderu domeny (wgrywamy **zawartość**, nie sam folder).
- `westbridge-private/` wgrywamy **o jeden poziom wyżej** niż folder domeny, obok niego. Na serwerze leży tam prawdziwy `config.php` (adresy formularza, LinkedIn), który nie trafia do repo. Wzór: `config.example.php`.

Jeśli konto FTP nie pozwala wyjść ponad folder strony, `westbridge-private/` może leżeć w środku folderu strony. Skrypty same go znajdą, a `.htaccess` blokuje do niego dostęp z przeglądarki.

## Zmiany
1. Edytujemy pliki w `public/`.
2. Po każdej zmianie `public/assets/consent.js` podbijamy numer w `consent.js?v=N` w `public/index.html` i `public/polityka-prywatnosci.html`. Serwer trzyma pliki JS w cache przez 7 dni, bez tego odwiedzający zobaczą starą wersję.
3. Wgrywamy zmienione pliki przez FTP (FileZilla), z tymi samymi ścieżkami.

Bez myślników długich w treściach, zakresy z łącznikiem (15-120).

## Cookies i analityka
`public/assets/consent.js`: banner zgód (vanilla-cookieconsent 3.1), Consent Mode v2 z domyślnym "denied". Google Tag Manager (GTM-P6LQPH5R, w nim GA4 G-E22Y5KDCL9) ładuje się dopiero po zgodzie na analitykę. Do czasu decyzji strona jest zablokowana (poza polityką prywatności). Nowe narzędzie = nowa kategoria w bannerze i wpis w polityce prywatności.

## Formularz (`public/api/contact.php`)
Wysyła zapytanie przez `mail()` na `contact_to`, z `Reply-To` ustawionym na adres klienta. Ochrona przed spamem: ukryte pole honeypot, minimalny czas wypełnienia 3 s, limit 5 zapytań na godzinę z jednego IP (hash w `westbridge-private/contact-rate.json`), odporność na wstrzykiwanie nagłówków. Skrzynka `contact_from` musi istnieć na koncie home.pl, domena powinna mieć SPF i DKIM.

## LinkedIn (`public/api/linkedin-*.php`)
Posty pobiera serwer przez LinkedIn API (Community Management API, jednorazowe logowanie admina strony przez `linkedin-auth.php`), z cache i lokalnymi kopiami zdjęć. Bez konfiguracji sekcja pokazuje karty zastępcze.
