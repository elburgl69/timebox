<?php

/*
 * Timebox
 * Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Dutch versions of the default validation messages. :Attribute is the
    | field name with a capital first letter.
    |
    */

    'accepted' => ':Attribute moet worden geaccepteerd.',
    'accepted_if' => ':Attribute moet worden geaccepteerd als :other :value is.',
    'active_url' => ':Attribute moet een geldige URL zijn.',
    'after' => ':Attribute moet na :date liggen.',
    'after_or_equal' => ':Attribute moet op of na :date liggen.',
    'alpha' => ':Attribute mag alleen letters bevatten.',
    'alpha_dash' => ':Attribute mag alleen letters, cijfers, streepjes en liggende streepjes bevatten.',
    'alpha_num' => ':Attribute mag alleen letters en cijfers bevatten.',
    'any_of' => ':Attribute is ongeldig.',
    'array' => ':Attribute moet een lijst zijn.',
    'array_keys' => ':Attribute moet ten minste deze sleutels bevatten: :values.',
    'ascii' => ':Attribute mag alleen standaardtekens (ASCII) bevatten.',
    'base64' => ':Attribute moet een geldige base64-tekst zijn.',
    'before' => ':Attribute moet voor :date liggen.',
    'before_or_equal' => ':Attribute moet op of voor :date liggen.',
    'between' => [
        'array' => ':Attribute moet tussen :min en :max items bevatten.',
        'file' => ':Attribute moet tussen :min en :max kilobytes groot zijn.',
        'numeric' => ':Attribute moet tussen :min en :max liggen.',
        'string' => ':Attribute moet tussen :min en :max tekens lang zijn.',
    ],
    'boolean' => ':Attribute moet aan of uit staan.',
    'can' => ':Attribute bevat een waarde waarvoor je geen toestemming hebt.',
    'confirmed' => 'De bevestiging van :attribute komt niet overeen.',
    'contains' => ':Attribute mist een verplichte waarde.',
    'current_password' => 'Het wachtwoord is onjuist.',
    'date' => ':Attribute moet een geldige datum zijn.',
    'date_equals' => ':Attribute moet gelijk zijn aan :date.',
    'date_format' => ':Attribute moet de opmaak :format hebben.',
    'decimal' => ':Attribute moet :decimal decimalen hebben.',
    'declined' => ':Attribute moet worden geweigerd.',
    'declined_if' => ':Attribute moet worden geweigerd als :other :value is.',
    'different' => ':Attribute en :other moeten verschillen.',
    'digits' => ':Attribute moet uit :digits cijfers bestaan.',
    'digits_between' => ':Attribute moet tussen :min en :max cijfers bevatten.',
    'dimensions' => ':Attribute heeft ongeldige afmetingen.',
    'distinct' => ':Attribute bevat een dubbele waarde.',
    'doesnt_contain' => ':Attribute mag geen van deze waarden bevatten: :values.',
    'doesnt_end_with' => ':Attribute mag niet eindigen met een van de volgende waarden: :values.',
    'doesnt_start_with' => ':Attribute mag niet beginnen met een van de volgende waarden: :values.',
    'email' => ':Attribute moet een geldig e-mailadres zijn.',
    'encoding' => ':Attribute moet gecodeerd zijn als :encoding.',
    'ends_with' => ':Attribute moet eindigen met een van de volgende waarden: :values.',
    'enum' => 'De gekozen :attribute is ongeldig.',
    'exists' => 'De gekozen :attribute is ongeldig.',
    'extensions' => ':Attribute moet een van de volgende extensies hebben: :values.',
    'file' => ':Attribute moet een bestand zijn.',
    'filled' => ':Attribute moet een waarde hebben.',
    'gt' => [
        'array' => ':Attribute moet meer dan :value items bevatten.',
        'file' => ':Attribute moet groter zijn dan :value kilobytes.',
        'numeric' => ':Attribute moet groter zijn dan :value.',
        'string' => ':Attribute moet meer dan :value tekens bevatten.',
    ],
    'gte' => [
        'array' => ':Attribute moet :value of meer items bevatten.',
        'file' => ':Attribute moet :value kilobytes of groter zijn.',
        'numeric' => ':Attribute moet :value of groter zijn.',
        'string' => ':Attribute moet :value of meer tekens bevatten.',
    ],
    'hex_color' => ':Attribute moet een geldige hexadecimale kleur zijn.',
    'image' => ':Attribute moet een afbeelding zijn.',
    'in' => 'De gekozen :attribute is ongeldig.',
    'in_array' => ':Attribute moet voorkomen in :other.',
    'in_array_keys' => ':Attribute moet ten minste een van deze sleutels bevatten: :values.',
    'integer' => ':Attribute moet een geheel getal zijn.',
    'ip' => ':Attribute moet een geldig IP-adres zijn.',
    'ipv4' => ':Attribute moet een geldig IPv4-adres zijn.',
    'ipv6' => ':Attribute moet een geldig IPv6-adres zijn.',
    'json' => ':Attribute moet geldige JSON zijn.',
    'list' => ':Attribute moet een lijst zijn.',
    'lowercase' => ':Attribute mag alleen kleine letters bevatten.',
    'lt' => [
        'array' => ':Attribute moet minder dan :value items bevatten.',
        'file' => ':Attribute moet kleiner zijn dan :value kilobytes.',
        'numeric' => ':Attribute moet kleiner zijn dan :value.',
        'string' => ':Attribute moet minder dan :value tekens bevatten.',
    ],
    'lte' => [
        'array' => ':Attribute mag niet meer dan :value items bevatten.',
        'file' => ':Attribute moet :value kilobytes of kleiner zijn.',
        'numeric' => ':Attribute moet :value of kleiner zijn.',
        'string' => ':Attribute moet :value of minder tekens bevatten.',
    ],
    'mac_address' => ':Attribute moet een geldig MAC-adres zijn.',
    'max' => [
        'array' => ':Attribute mag niet meer dan :max items bevatten.',
        'file' => ':Attribute mag niet groter zijn dan :max kilobytes.',
        'numeric' => ':Attribute mag niet groter zijn dan :max.',
        'string' => ':Attribute mag niet uit meer dan :max tekens bestaan.',
    ],
    'max_digits' => ':Attribute mag niet meer dan :max cijfers bevatten.',
    'mimes' => ':Attribute moet een bestand zijn van het type: :values.',
    'mimetypes' => ':Attribute moet een bestand zijn van het type: :values.',
    'min' => [
        'array' => ':Attribute moet ten minste :min items bevatten.',
        'file' => ':Attribute moet ten minste :min kilobytes groot zijn.',
        'numeric' => ':Attribute moet ten minste :min zijn.',
        'string' => ':Attribute moet ten minste :min tekens bevatten.',
    ],
    'min_digits' => ':Attribute moet ten minste :min cijfers bevatten.',
    'missing' => ':Attribute moet ontbreken.',
    'missing_if' => ':Attribute moet ontbreken als :other :value is.',
    'missing_unless' => ':Attribute moet ontbreken tenzij :other :value is.',
    'missing_with' => ':Attribute moet ontbreken als :values aanwezig is.',
    'missing_with_all' => ':Attribute moet ontbreken als :values aanwezig zijn.',
    'multiple_of' => ':Attribute moet een veelvoud van :value zijn.',
    'not_in' => 'De gekozen :attribute is ongeldig.',
    'not_regex' => 'De opmaak van :attribute is ongeldig.',
    'numeric' => ':Attribute moet een getal zijn.',
    'password' => [
        'letters' => ':Attribute moet ten minste één letter bevatten.',
        'mixed' => ':Attribute moet ten minste één hoofdletter en één kleine letter bevatten.',
        'numbers' => ':Attribute moet ten minste één cijfer bevatten.',
        'symbols' => ':Attribute moet ten minste één leesteken of symbool bevatten.',
        'uncompromised' => 'Dit :attribute komt voor in een datalek. Kies een ander :attribute.',
    ],
    'present' => ':Attribute moet aanwezig zijn.',
    'present_if' => ':Attribute moet aanwezig zijn als :other :value is.',
    'present_unless' => ':Attribute moet aanwezig zijn tenzij :other :value is.',
    'present_with' => ':Attribute moet aanwezig zijn als :values aanwezig is.',
    'present_with_all' => ':Attribute moet aanwezig zijn als :values aanwezig zijn.',
    'prohibited' => ':Attribute is niet toegestaan.',
    'prohibited_if' => ':Attribute is niet toegestaan als :other :value is.',
    'prohibited_if_accepted' => ':Attribute is niet toegestaan als :other is geaccepteerd.',
    'prohibited_if_declined' => ':Attribute is niet toegestaan als :other is geweigerd.',
    'prohibited_unless' => ':Attribute is niet toegestaan tenzij :other voorkomt in :values.',
    'prohibits' => ':Attribute maakt :other ongeldig.',
    'regex' => 'De opmaak van :attribute is ongeldig.',
    'required' => ':Attribute is verplicht.',
    'required_array_keys' => ':Attribute moet waarden bevatten voor: :values.',
    'required_if' => ':Attribute is verplicht als :other :value is.',
    'required_if_accepted' => ':Attribute is verplicht als :other is geaccepteerd.',
    'required_if_declined' => ':Attribute is verplicht als :other is geweigerd.',
    'required_unless' => ':Attribute is verplicht tenzij :other voorkomt in :values.',
    'required_with' => ':Attribute is verplicht als :values aanwezig is.',
    'required_with_all' => ':Attribute is verplicht als :values aanwezig zijn.',
    'required_without' => ':Attribute is verplicht als :values ontbreekt.',
    'required_without_all' => ':Attribute is verplicht als geen van :values aanwezig is.',
    'same' => ':Attribute en :other moeten overeenkomen.',
    'size' => [
        'array' => ':Attribute moet :size items bevatten.',
        'file' => ':Attribute moet :size kilobytes groot zijn.',
        'numeric' => ':Attribute moet :size zijn.',
        'string' => ':Attribute moet :size tekens lang zijn.',
    ],
    'starts_with' => ':Attribute moet beginnen met een van de volgende waarden: :values.',
    'string' => ':Attribute moet tekst zijn.',
    'timezone' => ':Attribute moet een geldige tijdzone zijn.',
    'unique' => 'Deze :attribute is al in gebruik.',
    'uploaded' => 'Het uploaden van :attribute is mislukt.',
    'uppercase' => ':Attribute mag alleen hoofdletters bevatten.',
    'url' => ':Attribute moet een geldige URL zijn.',
    'ulid' => ':Attribute moet een geldige ULID zijn.',
    'uuid' => ':Attribute moet een geldige UUID zijn.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The Dutch names of the application's form fields.
    |
    */

    'attributes' => [
        'name' => 'naam',
        'email' => 'e-mailadres',
        'password' => 'wachtwoord',
        'password_confirmation' => 'wachtwoordbevestiging',
        'current_password' => 'huidig wachtwoord',
        'code' => 'code',
        'recovery_code' => 'herstelcode',
        'membership_type' => 'lidmaatschap',
        'group_name' => 'groepsnaam',
        'organisation_name' => 'organisatienaam',
        'roepnaam' => 'roepnaam',
        'tussenvoegsel' => 'tussenvoegsel',
        'naam' => 'achternaam',
        'adres' => 'adres',
        'postcode' => 'postcode',
        'woonplaats' => 'woonplaats',
        'mobiel' => 'mobiel nummer',
        'telefoon' => 'telefoonnummer',
        'land' => 'land',
        'locale' => 'taal',
        'date' => 'datum',
        'title' => 'titel',
        'description' => 'omschrijving',
        'starts_at' => 'begintijd',
        'ends_at' => 'eindtijd',
        'focus_item_id' => 'focusitem',
        'due_at' => 'deadline',
        'status' => 'status',
        'user_id' => 'toegewezen aan',
        'parent_id' => 'bovenliggend focusitem',
        'timebox_item_id' => 'tijdblok',
        'timezone' => 'tijdzone',
        'default_timezone' => 'tijdzone',
        'last_modified' => 'laatst gewijzigd',
        'new_item_minutes' => 'maximale duur tijdblok',
        'use_available_time' => 'beschikbare tijd gebruiken',
        'reserve_log_time' => 'tijd reserveren voor logboek bijwerken',
        'log_time_minutes' => 'tijd voor bijwerken logboek',
        'calendar_interval_minutes' => 'agenda-interval',
        'calendar_days' => 'aantal dagen',
        'work_day_starts_at' => 'begin werkdag',
        'work_day_ends_at' => 'einde werkdag',
        'workdays' => 'werkdagen',
        'workdays.*' => 'werkdag',
        'require_two_factor' => 'tweestapsverificatie verplicht',
        'registration_open' => 'registratie open',
        'default_new_item_minutes' => 'maximale duur tijdblok',
        'invitation_valid_days' => 'geldigheid van uitnodigingen',
        'default_organisation_seat_limit' => 'plaatsen voor nieuwe organisaties',
        'is_admin' => 'beheerder',
        'can_create_groups' => 'mag groepen maken',
        'members_can_create_groups' => 'nieuwe leden mogen groepen maken',
        'members_can_invite_outsiders' => 'leden mogen mensen van buiten uitnodigen',
        'default_use_available_time' => 'beschikbare tijd gebruiken',
        'default_reserve_log_time' => 'tijd reserveren voor logboek bijwerken',
        'default_log_time_minutes' => 'tijd voor bijwerken logboek',
        'default_calendar_interval_minutes' => 'agenda-interval',
        'default_calendar_days' => 'aantal dagen',
        'default_work_day_starts_at' => 'begin werkdag',
        'default_work_day_ends_at' => 'einde werkdag',
        'default_workdays' => 'werkdagen',
        'default_workdays.*' => 'werkdag',
    ],

];
