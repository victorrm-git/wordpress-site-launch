# 1. Dominio y hosting

## Elegir el plan
- Comprueba primero si el usuario **ya tiene un plan** con sitio libre (por ejemplo, un plan Business de Hostinger admite muchas webs). Mejorar un plan existente suele salir más barato que contratar otro.
- Plan mínimo útil: varias webs, correo incluido y SSL gratuito. Evita planes de una sola web si va a tener más de un proyecto.
- Ojo con el precio de renovación: los descuentos exigen pagar varios años por adelantado y luego renuevan mucho más caro. El correo incluido a veces solo es gratis el primer año.

## Dominio en otro registrador
- **No hace falta trasladar el dominio.** Basta con cambiar sus nameservers a los del hosting y todo (web, correo, DNS) se gestiona desde el panel del hosting.
- Si quiere trasladarlo: tarda hasta 7 días, hay que desbloquearlo y pedir el código de autorización (Auth-code/EPP); el traslado suele añadir un año a la caducidad, así que no se pierde lo pagado. Hazlo con los DNS ya apuntando al hosting para que no haya cortes.

## Apuntar los nameservers
1. En el hosting: añadir web > dominio existente. El hosting muestra sus nameservers (en Hostinger suelen ser dos del tipo `*.dns-parking.com`).
2. En el registrador: Servidores DNS > **Personalizados** > pegar los dos nameservers > guardar.
3. Volver al hosting y pulsar "He actualizado los nameservers". La propagación tarda de minutos a unas horas.

**Antes de cambiarlos:** comprueba que el dominio no tenga correo ni otros servicios configurados en el registrador; dejarían de funcionar.

**Mientras se propaga:** los registros DNS (TXT de verificación, MX) se añaden en el **panel del hosting**, no en el registrador. Si el hosting pide un TXT para verificar el correo, lo más fácil es esperar a que el dominio conecte y lo verificará solo.
