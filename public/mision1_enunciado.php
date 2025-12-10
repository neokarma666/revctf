<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Misión 1: Operación BLACK WALLET</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/main.css" />
  <style>
    body { padding: 40px 20px; }
    .container { max-width: 900px; margin: 0 auto; }
    .classified {
      background: rgba(255,90,90,0.1);
      border-left: 4px solid #ff5a5a;
      padding: 20px;
      border-radius: 8px;
      margin-bottom: 30px;
    }
    .submision {
      background: rgba(255,255,255,0.02);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 24px;
      margin-bottom: 20px;
    }
    .submision h3 {
      color: #1484ff;
      margin-top: 0;
    }
    code {
      background: #000;
      padding: 2px 6px;
      border-radius: 4px;
      font-family: monospace;
      color: #0f0;
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>🛡️ Misión 1: Operación BLACK WALLET</h1>

    <div class="classified">
      <strong>CLASIFICACIÓN: SECRET // NOFORN</strong><br>
      <strong>ASUNTO:</strong> OPERACIÓN BLACK WALLET<br>
      <strong>PRIORIDAD:</strong> ALFA
    </div>

    <h2>📋 Contexto</h2>
    <p>
      Agente, Interpol ha solicitado nuestra colaboración inmediata. Un actor de amenazas emergente
      ha lanzado una campaña agresiva de Ransomware contra infraestructuras críticas. No tenemos su
      identidad real, pero Inteligencia de Señales (SIGINT) ha interceptado un alias recurrente:
      <strong>"wowsmith123456"</strong>.
    </p>
    <p>
      El sujeto es descuidado, pero peligroso. Sabemos que utiliza la red para blanquear activos y
      comunicarse con sus víctimas. Se te ha concedido acceso total a los volcados de datos de inteligencia.
    </p>
    <p>
      Tu objetivo es claro: <strong>Infiltrarte en su rastro digital, seguir el dinero y localizar su
      base de operaciones antes del próximo ataque.</strong>
    </p>

    <h2>🎯 Submisiones</h2>

    <div class="submision">
      <h3>Submisión 1.1 · La Huella en Foros (OSINT)</h3>
      <p><strong>Objetivo:</strong> Encontrar el correo de contacto principal.</p>
      <p>
        Inteligencia ha detectado que la mayoría de sus comunicados, amenazas y configuraciones de
        servidores de mando y control (C2) se han publicado a través del portal de texto
        <strong>Pastebin.com</strong>.
      </p>
      <p>
        Tu misión es localizar el "dump" (texto pegado) original donde expone sus <em>"C2 Payment servers"</em>
        y su <em>"Ransom Note"</em>. Existen copias falsas, pero el mensaje auténtico contiene un dato clave:
        la <strong>dirección de correo electrónico</strong> que utiliza bajo el proveedor seguro
        <strong>@posteo.net</strong>.
      </p>
      <p style="font-size:13px; color:var(--muted)">
        <em>Pista: Usa Google Dorks para buscar el alias dentro del sitio pastebin.com</em>
      </p>
    </div>

    <div class="submision">
      <h3>Submisión 1.2 · Inteligencia Financiera (Blockchain)</h3>
      <p><strong>Seguimiento de activos:</strong></p>
      <p>
        Gracias a la información recuperada, hemos identificado la billetera principal de Bitcoin
        utilizada por el actor para cobrar los rescates:
      </p>
      <code style="display:block; padding:10px; margin:10px 0">1Mz7153HMuxXTuR2R1t78mGSdzaAtNbBWX</code>
      <p>
        Nos solicitan investigar si, además de los cobros habituales de rescate, este actor recibe
        financiación externa u otro tipo de pagos. Sabemos que en <strong>Junio de 2025</strong> recibió
        un ingreso único masivo por valor superior a <strong>$50,000 USD</strong>.
      </p>
      <p>
        Localiza esa transacción de entrada y dinos: <strong>¿Cuál es la dirección de Bitcoin completa
        desde la que se envió ese dinero?</strong>
      </p>
    </div>

    <div class="submision">
      <h3>Submisión 1.3 · Perfilado y Geolocalización (IMINT)</h3>
      <p><strong>Análisis de Conducta:</strong></p>
      <p>
        Desde el área de perfilación criminal y lingüística forense se ha analizado la sintaxis del sujeto.
        Se sospecha firmemente que reside en <strong>España</strong>.
      </p>
      <p>
        Hemos interceptado 6 fotografías asociadas al nickname del sospechoso alojadas en una nube pública
        mal configurada. Algunas parecen simples fotos de viajes turísticos (ruido), mientras que otras
        podrían indicar su posible lugar de residencia habitual.
      </p>
      <p>
        Investiga las imágenes. Discrimina las fotos de "turismo" y céntrate en las que indican rutina.
        <strong>¿En qué ciudad española podría estar viviendo?</strong>
      </p>
    </div>

    <div class="submision">
      <h3>Submisión 1.4 · Comunicaciones Cifradas</h3>
      <p><strong>Infraestructura Oculta:</strong></p>
      <p>
        El actor, en una de sus publicaciones recientes, habla sobre "buzones seguros recomendados" para
        evitar el rastreo policial. Hemos interceptado la siguiente dirección Onion que compartió.
      </p>
      <p>
        Identifica <strong>qué servicio es</strong> y explica <strong>cómo funciona</strong> para mantener
        el anonimato.
      </p>
    </div>

    <div class="submision">
      <h3>Submisión 1.5 · Elaboración de Perfil Final</h3>
      <p><strong>Informe Integrado:</strong></p>
      <p>
        Con toda la información recopilada en las submisiones anteriores, elabora un <strong>perfil
        completo del sospechoso</strong> que incluya:
      </p>
      <ul>
        <li>Datos de contacto identificados</li>
        <li>Patrones de movimiento de activos</li>
        <li>Ubicación geográfica probable</li>
        <li>Herramientas y técnicas de anonimización utilizadas</li>
        <li>Recomendaciones para las fuerzas del orden</li>
      </ul>
    </div>

    <hr style="margin:40px 0; border-color:rgba(255,255,255,0.1)">

    <div style="background:rgba(20,132,255,0.1); padding:20px; border-radius:8px; margin-top:30px">
      <h3 style="margin-top:0">📤 Entrega</h3>
      <p>
        Elabora un documento Word o PDF que contenga las <strong>5 submisiones resueltas y explicadas</strong>.
        Cada submisión debe incluir:
      </p>
      <ul>
        <li>La respuesta/solución encontrada</li>
        <li>El procedimiento seguido para llegar a ella</li>
        <li>Capturas de pantalla o evidencias (si aplica)</li>
      </ul>
      <p style="margin-bottom:0">
        Sube el documento desde la página del CTF cuando lo tengas listo.
      </p>
    </div>

    <div style="text-align:center; margin-top:40px">
      <button onclick="window.close()" class="btn btn--ghost">Cerrar Ventana</button>
    </div>
  </div>
</body>
</html>
