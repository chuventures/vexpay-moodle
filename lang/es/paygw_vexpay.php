<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Strings for component 'paygw_vexpay', language 'es'.
 *
 * @package    paygw_vexpay
 * @copyright  2026 Chu Capital, C.A.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['apikey'] = 'Clave de API';
$string['apikey_help'] = 'Cópiala desde tu portal de VEX Pay (Desarrolladores > Claves de API). Las claves de prueba llevan _test_; úsalas para probar todo el flujo sin dinero real.';
$string['backtoitem'] = 'Volver al curso';
$string['checkagain'] = 'Comprobar de nuevo';
$string['checkouterror'] = 'No pudimos abrir el checkout de VEX Pay. Intenta de nuevo en unos minutos.';
$string['error:amount'] = 'Este elemento no tiene un monto a pagar.';
$string['error:currency'] = 'VEX Pay solo recibe pagos en dólares (USD) y bolívares (VES).';
$string['error:delivery'] = 'No se pudo entregar el pedido.';
$string['error:keyformat'] = 'Esto no parece una clave de API de VEX Pay.';
$string['error:keyrefused'] = 'VEX Pay no aceptó esta clave de API. Cópiala de nuevo desde tu portal de VEX Pay (Desarrolladores > Claves de API).';
$string['error:keyrequired'] = 'Para activar VEX Pay, escribe la clave de API del modo elegido.';
$string['error:keyunchecked'] = 'No pudimos comprobar la clave con VEX Pay. Intenta de nuevo en unos minutos.';
$string['error:livekeyintest'] = 'Esta es una clave real. Ponla en el campo de la clave real, o usa aquí una clave de prueba.';
$string['error:notconfigured'] = 'VEX Pay no está configurado en esta cuenta de pago.';
$string['error:returnlink'] = 'Este enlace de pago no es válido.';
$string['error:secretformat'] = 'Esto no parece un secreto de firma de webhook de VEX Pay.';
$string['error:testkeyinlive'] = 'Esta es una clave de prueba. Ponla en el campo de la clave de prueba, o usa aquí una clave real.';
$string['gatewaydescription'] = 'Paga en bolívares o dólares en el checkout seguro de VEX Pay.';
$string['gatewayname'] = 'VEX Pay';
$string['liveapikey'] = 'Clave de API real';
$string['livewebhooksecret'] = 'Secreto de firma del webhook real';
$string['mode'] = 'Modo';
$string['mode:live'] = 'Real (pagos reales)';
$string['mode:test'] = 'Prueba';
$string['mode_help'] = 'Prueba usa la clave de prueba: no se cobra nada. Cambia a Real cuando estés listo para recibir pagos reales. Cada pago conserva el modo en que empezó.';
$string['paymentcanceled'] = 'Saliste del checkout de VEX Pay sin pagar. Puedes intentarlo de nuevo cuando quieras.';
$string['paymentconfirmed'] = 'VEX Pay confirmó tu pago. ¡Gracias!';
$string['paymentfailed'] = 'El pago no se completó y el checkout se cerró. Puedes intentarlo de nuevo.';
$string['paymentpending'] = 'Estamos esperando que VEX Pay confirme tu pago. Esta página vuelve a comprobarlo cuando la recargas; además, recibes el acceso por tu cuenta en cuanto VEX Pay lo confirme.';
$string['paymentunderpaid'] = 'Tu pago llegó incompleto, así que no se dio el acceso. Escríbele al sitio para resolverlo.';
$string['pluginname'] = 'VEX Pay';
$string['pluginname_desc'] = 'El plugin de VEX Pay recibe pagos en bolívares y dólares a través del checkout de VEX Pay. Configura las claves en cada cuenta de pago.';
$string['privacy:metadata:paygw_vexpay'] = 'Una fila por intento de pago con VEX Pay, para seguir el pago y entregar el pedido una sola vez.';
$string['privacy:metadata:paygw_vexpay:amount'] = 'El monto cobrado.';
$string['privacy:metadata:paygw_vexpay:component'] = 'El componente del elemento pagado.';
$string['privacy:metadata:paygw_vexpay:currency'] = 'La moneda del monto.';
$string['privacy:metadata:paygw_vexpay:itemid'] = 'El elemento pagado.';
$string['privacy:metadata:paygw_vexpay:method'] = 'El método de pago que informó VEX Pay.';
$string['privacy:metadata:paygw_vexpay:reference'] = 'La referencia del checkout enviada a VEX Pay.';
$string['privacy:metadata:paygw_vexpay:status'] = 'El estado del pago que informó VEX Pay.';
$string['privacy:metadata:paygw_vexpay:timecreated'] = 'Cuándo se abrió el checkout.';
$string['privacy:metadata:paygw_vexpay:userid'] = 'El usuario que paga.';
$string['privacy:metadata:paygw_vexpay:vexpaymentid'] = 'El ID del pago en VEX Pay.';
$string['privacy:metadata:vexpay'] = 'Para abrir el checkout, el plugin envía a VEX Pay el monto, la descripción del elemento y una referencia. No envía el nombre ni el correo del usuario; quien paga escribe sus datos de pago en la página de VEX Pay.';
$string['privacy:metadata:vexpay:amount'] = 'El monto a pagar.';
$string['privacy:metadata:vexpay:description'] = 'La descripción del elemento pagado.';
$string['privacy:metadata:vexpay:reference'] = 'Una referencia que une el pago con este sitio.';
$string['returntitle'] = 'Pago con VEX Pay';
$string['task:checkpayments'] = 'Comprobar pagos de VEX Pay';
$string['testapikey'] = 'Clave de API de prueba';
$string['testwebhooksecret'] = 'Secreto de firma del webhook de prueba';
$string['webhooksecret'] = 'Secreto de firma del webhook';
$string['webhooksecret_help'] = 'Opcional, pero recomendado. En tu portal de VEX Pay (Desarrolladores > Webhooks) crea un webhook con la URL de abajo y pega aquí su secreto de firma, en el campo del mismo modo. Sin él, el acceso se da cuando el estudiante vuelve del checkout o en la siguiente comprobación programada.';
$string['webhookurl'] = 'URL del webhook';
$string['webhookurl_desc'] = 'Usa esta URL para el webhook en tu portal de VEX Pay, con los eventos {$a->events}.';
