// Datos generales de contacto y enlaces. Edita aquí y se actualiza todo el sitio.

export const SITE_URL = 'https://comunicalo.mx';

export const EMPRESA = {
  nombre: 'Comunícalo de México',
  razonSocial: 'Comunícalo de México S.A. de C.V.',
  concesion: 'Título de Concesión Única otorgado por el Gobierno Federal (IFT)',
  // Domicilio fiscal (el que se muestra en el sitio y en el mapa)
  direccion: 'Convento de Churubusco 4, Jardines de Santa Mónica, 54050 Tlalnepantla, Méx.',
  direccionCorta: 'Jardines de Santa Mónica, Tlalnepantla, Edo. de México',
  mapa: 'https://maps.app.goo.gl/x4ua1tcNWy2kYbyL6',
  direccionFiscal: 'Convento de Churubusco 4, Jardines de Santa Mónica, 54050 Tlalnepantla, Méx.',
  horario: 'Lunes a viernes de 9:00 a 18:00 h',
  experiencia: 'Socios y directivos con más de 30 años en telecomunicaciones',
};

export const TELEFONOS = {
  empresas: { label: 'Empresas y Eventos', num: '55 2601 4888', href: 'tel:+525526014888' },
  empresas2: { label: 'Empresas y Eventos', num: '55 5239 4748', href: 'tel:+525552394748' },
  hogar: { label: 'Servicios residenciales', num: '55 2601 4010', href: 'tel:+525526014010' },
  // Líneas directas por área. La coma en href es una pausa: el teléfono marca la extensión u opción solo.
  ventasEmpresas: { label: 'Oficina', num: '55 2601 4888 ext. 354', href: 'tel:+525526014888,354' },
  ventasEmpresasCel: { label: 'Celular y WhatsApp', num: '55 2572 7241', href: 'tel:+525525727241' },
  noc: { label: 'Teléfono 24/7', num: '55 2601 4888 opción 1 › 1', href: 'tel:+525526014888,1,1' },
  facturacion: { label: 'Teléfono', num: '55 5239 4748 ext. 318', href: 'tel:+525552394748,318' },
  ventasHogar: { label: 'Teléfono', num: '55 2601 4010 opción 1', href: 'tel:+525526014010,1' },
  ventasHogarCel: { label: 'Celular y WhatsApp', num: '55 1802 0595', href: 'tel:+525518020595' },
  soporteHogar: { label: 'Teléfono', num: '55 2601 4010 opción 2', href: 'tel:+525526014010,2' },
  cobranzaHogar: { label: 'Teléfono', num: '55 2601 4010 opción 3', href: 'tel:+525526014010,3' },
  // MAXVISION (Otumba y Axapusco): solo se muestran en su página
  maxvisionFijo: { label: 'Teléfono fijo', num: '592 922 3842', href: 'tel:+525929223842' },
  maxvisionCel: { label: 'Celular y WhatsApp', num: '56 5096 3559', href: 'tel:+525650963559' },
  // Del diagrama oficial de contratación: aclaraciones, quejas y pagos
  atencion: { label: 'Atención y pagos', num: '55 5239 4748 ext. 320', href: 'tel:+525552394748,320' },
};

export const EMAIL_VENTAS = 'comercialempresarial@comunicalo.mx';

export const WHATSAPP_NUM = '525525727241';
// Bot de WhatsApp de Hogar (administración, aclaraciones, quejas y reporte de pagos): +52 1 55 7877 0441
export const WHATSAPP_BOT_HOGAR = '525578770441';

// A dónde llega cada solicitud según el área. Los formularios y botones de cotización
// toman de aquí el WhatsApp y el correo; lead.php usa la misma clave para el aviso por correo.
export const AREAS = {
  ventasEmpresas: { wa: '525525727241', email: 'comercialempresarial@comunicalo.mx' },
  noc: { wa: '525610685395', email: 'noc@comunicalo.mx' },
  facturacion: { email: 'facturacion@comunicalo.mx' },
  // Ventas Hogar no tiene correo propio: su "Envíala por correo" cae en comercialempresarial@ (valor por omisión de mailtoUrl)
  ventasHogar: { wa: '525518020595' },
  soporteHogar: { email: 'soporte_residencial@comunicalo.mx' },
  cobranzaHogar: { wa: WHATSAPP_BOT_HOGAR, email: 'residencial@comunicalo.mx' },
  quejasHogar: { wa: WHATSAPP_BOT_HOGAR, email: 'atc_clientes@comunicalo.mx' },
  // MAXVISION: ventas y administración con números propios; las fallas las atiende soporteHogar.
  // Sin correo propio: su "Envíala por correo" cae en comercialempresarial@.
  ventasMaxvision: { wa: '525650963559' },
};

// Intereses del formulario general que atiende Ventas Hogar; el resto va a Ventas Empresas.
const INTERESES_HOGAR = ['hogar'];
export function areaDeInteres(interes) {
  return INTERESES_HOGAR.includes(interes) ? 'ventasHogar' : 'ventasEmpresas';
}

export const LINKS = {
  pagos: 'https://portalclientes.grupocomunicalo.mx/portal/login',
  // Mismo portal: los clientes de Tizayuca solicitan ahí el cambio a las nuevas velocidades (nuevo contrato)
  portalClientes: 'https://portalclientes.grupocomunicalo.mx/portal/login',
  speedtest: 'https://www.speedtest.net/',
  facebook: 'https://www.facebook.com/Comun%C3%ADcalo-de-M%C3%A9xico-834196273400398/',
  twitter: 'https://twitter.com/ComunicaloMx',
  maxvisionSitio: 'https://maxvision.tv',
  iftComparador: 'https://comparador.ift.org.mx/',
  profeco: 'https://www.gob.mx/profeco',
};

// Asesor (vendedor) que compartió su QR: ?a=CODIGO. El código se valida con /api/asesor.php, que solo
// responde asesores activos dados de alta en el panel (/admin): nadie puede inventar un nombre o celular.
// Se recuerda 30 días y se vuelve a validar en cada visita (si lo dan de baja, desaparece).
const CLAVE_ASESOR = 'asesor';
const DIAS_ASESOR = 30;
const MARCA_ASESOR = 'Cliente del QR del asesor';
// WhatsApp de ventas que se cambia por el del asesor, según lo que vende
const MARCA_DE_NUM = { [AREAS.ventasHogar.wa]: 'hogar', [AREAS.ventasMaxvision.wa]: 'maxvision' };

export const formatoCelular = (c) => c.replace(/^(\d{2})(\d{4})(\d{4})$/, '$1 $2 $3');
export const normalizarCodigo = (c) => {
  const s = String(c || '').trim().toUpperCase();
  return /^[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{6}$/.test(s) ? s : '';
};

// Datos públicos del asesor activo, o null si el código no existe o está dado de baja.
// Lanza error si no hay conexión. `visita`: cuenta el escaneo en el panel.
export async function consultarAsesor(codigo, visita = false) {
  const r = await fetch(`/api/asesor.php?c=${encodeURIComponent(codigo)}${visita ? '&v=1' : ''}`);
  if (r.status === 404) return null;
  if (!r.ok) throw new Error(`asesor.php ${r.status}`);
  const d = await r.json();
  // cel: WhatsApp; tel: llamadas (puede ser otra línea)
  return { codigo: d.codigo, nombre: d.nombre, cel: d.celular, tel: d.telefono || d.celular, marcas: d.marcas };
}

const leerGuardado = () => {
  try {
    const a = JSON.parse(localStorage.getItem(CLAVE_ASESOR) || 'null');
    return a?.codigo && Date.now() - a.t < DIAS_ASESOR * 864e5 ? a : null;
  } catch { return null; } // también en el prerender, donde no existe localStorage
};
const guardar = (a) => {
  try { a ? localStorage.setItem(CLAVE_ASESOR, JSON.stringify(a)) : localStorage.removeItem(CLAVE_ASESOR); } catch { /* modo privado */ }
};

// codigoInvalido: el cliente abrió un QR cuyo código no es de un asesor activo (posible volante falso)
let estado = { listo: false, codigoInvalido: false };
export const estadoAsesor = () => estado;

// Se llama al cargar el sitio (main.jsx). Avisa con el evento "asesor" cuando termina.
export async function verificarAsesorDeUrl() {
  const q = new URLSearchParams(location.search);
  const previo = leerGuardado();
  const codigo = q.has('a') ? normalizarCodigo(q.get('a')) : previo?.codigo;
  let invalido = q.has('a') && !codigo;
  if (codigo) {
    try {
      const a = await consultarAsesor(codigo, q.has('a'));
      if (a) guardar({ ...a, t: q.has('a') ? Date.now() : previo.t });
      else {
        guardar(null);
        invalido = q.has('a');
      }
    } catch { /* sin conexión: se conserva lo guardado */ }
  } else if (invalido) guardar(null);
  estado = { listo: true, codigoInvalido: invalido };
  window.dispatchEvent(new Event('asesor'));
}

// { codigo, nombre, cel, tel, marcas } del asesor verificado del cliente, o null
export const asesorActual = leerGuardado;

// Los WhatsApp a ventas Hogar/MAXVISION de un cliente con asesor van directo al celular del asesor
// (ventas recibe la copia por correo y en la base, vía registrarLead)
export function whatsappUrl(mensaje, num = WHATSAPP_NUM) {
  const marca = MARCA_DE_NUM[num];
  const asesor = marca && asesorActual();
  if (asesor && (asesor.marcas === 'ambas' || asesor.marcas === marca)) {
    num = `52${asesor.cel}`;
    if (!mensaje.includes(MARCA_ASESOR)) mensaje = `${mensaje}\n\n(${MARCA_ASESOR} ${asesor.nombre} · comunicalo.mx)`;
  }
  return `https://wa.me/${num}?text=${encodeURIComponent(mensaje)}`;
}

// WhatsApp directo al asesor para los botones de contacto (los formularios usan whatsappUrl)
export const whatsappAsesor = (asesor) => `https://wa.me/52${asesor.cel}?text=${encodeURIComponent(`Hola ${asesor.nombre}, vi los paquetes en comunicalo.mx y quiero más información.`)}`;

// Los enlaces de WhatsApp del HTML prerenderizado no traen al asesor: se completa al hacer clic
export function completarEnlaceWhatsapp(a) {
  const m = a.href.match(/^https:\/\/wa\.me\/(\d+)(?:\?text=(.*))?$/);
  if (m) a.href = whatsappUrl(decodeURIComponent(m[2] || ''), m[1]);
}

export function mailtoUrl(asunto, cuerpo, email = EMAIL_VENTAS) {
  return `mailto:${email}?subject=${encodeURIComponent(asunto)}&body=${encodeURIComponent(cuerpo)}`;
}

// Guarda el lead en el servidor (MySQL + aviso por correo) en segundo plano.
// No se espera la respuesta para que el navegador no bloquee la ventana de WhatsApp.
export function registrarLead(datos) {
  try {
    fetch('/api/lead.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      // El servidor valida el código y anota al asesor en el lead
      body: JSON.stringify({ ...datos, asesor: asesorActual()?.codigo || '', pagina: window.location.pathname }),
      keepalive: true,
    }).catch(() => {});
  } catch { /* sin conexión o navegador antiguo: WhatsApp sigue funcionando */ }
}
