# 🤖 Telegram Direct Billing Bot

Este repositorio contiene la implementación de un bot de Telegram que se conecta directamente con la API de facturación del sistema, sin depender de plataformas intermedias como n8n. Esta arquitectura garantiza mayor resiliencia ante caídas de servicios externos (como AWS) y permite una respuesta más rápida y autónoma.

## 🧩 Estructura del Proyecto

- `config.php`  
  Contiene las credenciales necesarias para autenticar con la API de facturación, incluyendo el `API_KEY` y parámetros de configuración del entorno.

- `set_webhook.php`  
  Script para registrar el webhook del bot ante Telegram. Define la URL donde Telegram enviará los mensajes entrantes.

- `webhook.php`  
  Punto de entrada para los mensajes recibidos desde Telegram. Este archivo:
  - Extrae `chat_id`, `message`, y `username` del payload.
  - Envía el `message` a la API de procesamiento semántico (DeepSeek) para convertirlo en un JSON estructurado.
  - Si el JSON es válido, lo envía a la API de facturación.
  - Devuelve el PDF de la factura al usuario vía Telegram.

## 🚀 Cómo Funciona

1. El usuario envía un mensaje al bot de Telegram.
2. Telegram lo reenvía al endpoint definido en `set_webhook.php`.
3. `webhook.php` procesa el mensaje:
   - Extrae los datos relevantes.
   - Llama a DeepSeek para interpretar el mensaje.
   - Si la respuesta es válida, se genera la factura.
   - El PDF de la factura se envía de vuelta al usuario.

## 🛡️ Ventajas de esta arquitectura

- **Independencia de terceros**: No depende de n8n ni de servicios externos.
- **Alta disponibilidad**: Corre directamente sobre la infraestructura del sistema.
- **Respuesta inmediata**: Menor latencia en la generación de facturas.
- **Resiliencia**: En caso de caída de AWS u otros servicios, el bot sigue funcionando.

## 🔧 Requisitos

- Servidor con PHP habilitado.
- Acceso a la API de facturación.
- Token de bot de Telegram.
- API de procesamiento semántico (DeepSeek).

## 📦 Instalación

1. Clona el repositorio en tu servidor:

   ```bash
   git clone https://github.com/tuusuario/telegram-direct-billing.git
