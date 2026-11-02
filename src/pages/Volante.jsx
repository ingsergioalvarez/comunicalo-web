import React, { useEffect, useMemo, useState } from 'react';
import { QrCode, Download, Share2, Printer, Copy, Check, X, CheckCircle2, BadgeCheck } from 'lucide-react';
import qrcode from 'qrcode-generator';
import { useRouter } from '../router';
import { WhatsAppIcon } from '../components/Icon';
import { SITE_URL, consultarAsesor, normalizarCodigo, formatoCelular } from '../data/site';
import { imgResp } from '../imagenes';
import {
  ZONAS_HOGAR, PRECIO_DESDE_HOGAR, PLANES_MAXICOM, PLANES_TRIPLE_PLAY, PLAN_TV, COBERTURA_MAXVISION, formatoPrecio,
} from '../data/planes';

// Volante con QR de un asesor dado de alta en el panel (/admin → botón "Volante" → /volante?c=CODIGO).
// Nombre y celular salen del registro (/api/asesor.php): aquí no se pueden escribir, así nadie arma un
// volante oficial con otro número. El QR abre /hogar o /maxvision con ?a=CODIGO; ahí el cliente ve al
// asesor como verificado y su WhatsApp va directo al asesor (ver verificarAsesorDeUrl en data/site.js).

const minimo = (planes) => Math.min(...planes.map((p) => p.precio));
const megas = ZONAS_HOGAR.flatMap((z) => z.planes.map((p) => p.bajada));
const municipiosHogar = [...new Set(ZONAS_HOGAR.map((z) => z.nombre.split(' — ')[0].replace(' de Berriozábal', '').replace(' de Baz', '')))];

const MARCAS = {
  hogar: {
    ruta: '/hogar',
    nombre: 'Comunícalo Hogar',
    logo: '/img/logo-comunicalo.png',
    foto: '/img/hogar-familia.webp',
    titulo: 'Internet y teléfono para tu casa',
    precio: PRECIO_DESDE_HOGAR,
    puntos: [
      `Internet de ${Math.min(...megas)} a ${Math.max(...megas)} Megas`,
      'Línea telefónica fija incluida',
      'Paquetes con TV en zonas seleccionadas',
      'Sin plazo forzoso',
    ],
    zonas: municipiosHogar.join(' · '),
    colores: ['#0B1E38', '#1F4BA5'],
    mensaje: (url) => `¡Hola! Te comparto los paquetes de internet y teléfono para tu casa de Comunícalo: desde ${formatoPrecio(PRECIO_DESDE_HOGAR)} al mes y sin plazo forzoso. Revisa los precios de tu zona y cotiza en un minuto aquí: ${url}`,
  },
  maxvision: {
    ruta: '/maxvision',
    nombre: 'MAXVISION',
    logo: '/img/logo-maxvision.webp',
    foto: '/img/maxvision-familia.webp',
    titulo: 'Internet, teléfono y TV para tu casa',
    precio: Math.min(PLAN_TV.precio, minimo(PLANES_MAXICOM)),
    puntos: [
      `Internet + teléfono desde ${formatoPrecio(minimo(PLANES_MAXICOM))}`,
      `Internet + teléfono + TV desde ${formatoPrecio(minimo(PLANES_TRIPLE_PLAY))}`,
      `Solo TV: ${PLAN_TV.canales} canales por ${formatoPrecio(PLAN_TV.precio)}`,
      'Sin plazo forzoso',
    ],
    zonas: COBERTURA_MAXVISION.municipios.join(' y '),
    colores: ['#5C0A1E', '#D61F45'],
    mensaje: (url) => `¡Hola! Te comparto los paquetes de MAXVISION en ${COBERTURA_MAXVISION.municipios.join(' y ')}: internet, teléfono y TV para tu casa sin plazo forzoso. Conoce los precios y cotiza en un minuto aquí: ${url}`,
  },
};

const AVISO_VERIFICA = 'Verifica a tu asesor: el QR debe abrir comunicalo.mx y decir "Asesor verificado"';

function matrizQR(texto) {
  const q = qrcode(0, 'M');
  q.addData(texto);
  q.make();
  return { n: q.getModuleCount(), oscuro: (r, c) => q.isDark(r, c) };
}

// QR en SVG: un rectángulo por cada tramo de módulos oscuros de la fila
function CodigoQR({ texto, etiqueta }) {
  const { n, d } = useMemo(() => {
    const { n, oscuro } = matrizQR(texto);
    let d = '';
    for (let r = 0; r < n; r++) {
      for (let c = 0; c < n; c++) {
        if (!oscuro(r, c)) continue;
        let fin = c;
        while (fin + 1 < n && oscuro(r, fin + 1)) fin++;
        d += `M${c} ${r}h${fin - c + 1}v1H${c}z`;
        c = fin;
      }
    }
    return { n, d };
  }, [texto]);
  return (
    <svg className="qr" viewBox={`-3 -3 ${n + 6} ${n + 6}`} shapeRendering="crispEdges" role="img" aria-label={etiqueta}>
      <rect x="-3" y="-3" width={n + 6} height={n + 6} fill="#fff" />
      <path d={d} fill="#0B1B30" />
    </svg>
  );
}

function cargarImagen(src) {
  return new Promise((ok, falla) => {
    const img = new Image();
    img.onload = () => ok(img);
    img.onerror = falla;
    img.src = src;
  });
}

// Texto en varias líneas que no pasen de `ancho`; devuelve la y siguiente
function parrafo(ctx, texto, x, y, ancho, alto) {
  let linea = '';
  for (const palabra of texto.split(' ')) {
    const prueba = linea ? `${linea} ${palabra}` : palabra;
    if (linea && ctx.measureText(prueba).width > ancho) {
      ctx.fillText(linea, x, y);
      linea = palabra;
      y += alto;
    } else linea = prueba;
  }
  ctx.fillText(linea, x, y);
  return y + alto;
}

// Volante en imagen (1080 de ancho, alto según el contenido) para estados de WhatsApp o redes.
// asesor: { nombre, cel } del registro
async function dibujarVolante(m, url, asesor) {
  await document.fonts?.ready;
  const W = 1080, F = "'Plus Jakarta Sans', system-ui, sans-serif";
  const cv = document.createElement('canvas');
  cv.width = W;
  cv.height = 2200; // se recorta al final
  const ctx = cv.getContext('2d');

  const fondo = ctx.createLinearGradient(0, 0, W, cv.height * 0.8);
  fondo.addColorStop(0, m.colores[0]);
  fondo.addColorStop(1, m.colores[1]);
  ctx.fillStyle = fondo;
  ctx.fillRect(0, 0, W, cv.height);

  const caja = (x, y, w, h, r) => { ctx.beginPath(); ctx.roundRect(x, y, w, h, r); ctx.fill(); };

  // Foto del banner de la página, desvanecida hacia el fondo
  const FH = 560;
  const foto = await cargarImagen(m.foto).catch(() => null);
  if (foto) {
    const capa = document.createElement('canvas');
    capa.width = W;
    capa.height = FH;
    const c2 = capa.getContext('2d');
    const k = Math.max(W / foto.width, FH / foto.height);
    c2.drawImage(foto, (W - foto.width * k) / 2, (FH - foto.height * k) / 2, foto.width * k, foto.height * k);
    const mascara = c2.createLinearGradient(0, 0, 0, FH);
    mascara.addColorStop(0.45, 'rgba(0,0,0,1)');
    mascara.addColorStop(1, 'rgba(0,0,0,0)');
    c2.globalCompositeOperation = 'destination-in';
    c2.fillStyle = mascara;
    c2.fillRect(0, 0, W, FH);
    ctx.drawImage(capa, 0, 0);
  }

  // Logo sobre una pastilla blanca
  const logo = await cargarImagen(m.logo).catch(() => null);
  if (logo) {
    const lh = 80, lw = (logo.width / logo.height) * lh;
    ctx.fillStyle = '#fff';
    caja(60, 50, lw + 50, lh + 32, 22);
    ctx.drawImage(logo, 85, 66, lw, lh);
  }

  ctx.fillStyle = '#fff';
  ctx.font = `800 66px ${F}`;
  let y = parrafo(ctx, m.titulo, 70, 620, W - 140, 76);
  const arriba = y - 30;

  // Columna izquierda: precio y puntos
  ctx.font = `600 34px ${F}`;
  ctx.fillStyle = '#C9D8EA';
  ctx.fillText('desde', 70, arriba + 40);
  ctx.font = `800 130px ${F}`;
  ctx.fillStyle = '#F2A516';
  const precio = formatoPrecio(m.precio);
  ctx.fillText(precio, 70, arriba + 166);
  const anchoPrecio = ctx.measureText(precio).width;
  ctx.font = `700 40px ${F}`;
  ctx.fillStyle = '#fff';
  ctx.fillText('al mes', 70 + anchoPrecio + 18, arriba + 166);

  let yi = arriba + 250;
  ctx.font = `600 32px ${F}`;
  for (const p of m.puntos) {
    ctx.fillStyle = '#6EE7A0';
    ctx.fillText('✓', 70, yi);
    ctx.fillStyle = '#fff';
    yi = parrafo(ctx, p, 115, yi, 450, 40) + 14;
  }

  // Columna derecha: tarjeta del QR
  const qx = 610, qw = 400, qh = 510;
  ctx.fillStyle = '#fff';
  caja(qx, arriba, qw, qh, 32);
  const { n, oscuro } = matrizQR(url);
  const lado = 340, mod = lado / n, ox = qx + (qw - lado) / 2, oy = arriba + 30;
  ctx.fillStyle = '#0B1B30';
  for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) {
    if (oscuro(r, c)) ctx.fillRect(ox + c * mod, oy + r * mod, Math.ceil(mod), Math.ceil(mod));
  }
  ctx.textAlign = 'center';
  ctx.font = `800 32px ${F}`;
  ctx.fillText('Escanea y cotiza', qx + qw / 2, oy + lado + 56);
  ctx.font = `600 26px ${F}`;
  ctx.fillStyle = '#5A6F89';
  ctx.fillText('en 1 minuto', qx + qw / 2, oy + lado + 94);
  ctx.textAlign = 'left';

  // Pie: cobertura, asesor y su WhatsApp. Se mide primero para dibujar la caja a la altura del texto
  y = Math.max(yi, arriba + qh) + 40;
  ctx.font = `600 30px ${F}`;
  const lineas = Math.ceil(ctx.measureText(m.zonas).width * 1.1 / (W - 220)) || 1;
  const alto = 116 + lineas * 40 + 120;
  ctx.fillStyle = 'rgba(255,255,255,.12)';
  caja(70, y, W - 140, alto, 28);
  ctx.fillStyle = '#C9D8EA';
  ctx.font = `700 26px ${F}`;
  ctx.fillText('COBERTURA', 110, y + 52);
  ctx.fillStyle = '#fff';
  ctx.font = `600 30px ${F}`;
  let yp = parrafo(ctx, m.zonas, 110, y + 96, W - 220, 40) + 26;
  ctx.font = `800 36px ${F}`;
  ctx.fillText(`Tu asesor: ${asesor.nombre}`, 110, yp);
  yp += 60;
  ctx.font = `800 40px ${F}`;
  ctx.fillStyle = '#6EE7A0';
  ctx.fillText(`WhatsApp ${formatoCelular(asesor.cel)}`, 110, yp);

  y += alto + 70;
  ctx.font = `700 30px ${F}`;
  ctx.fillStyle = '#fff';
  ctx.textAlign = 'center';
  ctx.fillText(url.replace(/^https:\/\//, '').replace(/\?.*/, ''), W / 2, y);
  y += 46;
  ctx.font = `600 24px ${F}`;
  ctx.fillStyle = '#C9D8EA';
  ctx.fillText(AVISO_VERIFICA, W / 2, y);

  // Recorte al alto real
  const final = document.createElement('canvas');
  final.width = W;
  final.height = y + 50;
  final.getContext('2d').drawImage(cv, 0, 0);
  return new Promise((ok) => final.toBlob(ok, 'image/png'));
}

export default function Volante() {
  const { search } = useRouter();
  const codigo = normalizarCodigo(new URLSearchParams(search).get('c'));

  // null = cargando; false = código inválido o dado de baja
  const [asesor, setAsesor] = useState(null);
  useEffect(() => {
    if (!codigo) return setAsesor(false);
    let vigente = true;
    setAsesor(null);
    consultarAsesor(codigo).then((a) => vigente && setAsesor(a || false), () => vigente && setAsesor(false));
    return () => { vigente = false; };
  }, [codigo]);

  const marcasDisponibles = !asesor ? [] : asesor.marcas === 'ambas' ? ['hogar', 'maxvision'] : [asesor.marcas];
  const [elegida, setElegida] = useState('hogar');
  const clave = marcasDisponibles.includes(elegida) ? elegida : (marcasDisponibles[0] || 'hogar');
  const m = MARCAS[clave];

  const url = asesor ? `${SITE_URL}${m.ruta}?a=${asesor.codigo}` : '';
  const archivo = asesor ? `volante-${clave}-${asesor.nombre.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-')}.png` : '';

  const [grande, setGrande] = useState(false);
  const [copiado, setCopiado] = useState(false);
  const [puedeCompartir, setPuedeCompartir] = useState(false);
  useEffect(() => {
    try { setPuedeCompartir(!!navigator.canShare?.({ files: [new File([''], 'a.png', { type: 'image/png' })] })); } catch { /* no soportado */ }
  }, []);
  useEffect(() => {
    if (!grande) return;
    const alTeclear = (e) => e.key === 'Escape' && setGrande(false);
    addEventListener('keydown', alTeclear);
    return () => removeEventListener('keydown', alTeclear);
  }, [grande]);

  if (asesor === null) {
    return <section className="section"><div className="container center"><p className="lead">Cargando volante…</p></div></section>;
  }
  if (asesor === false) {
    return (
      <section className="section">
        <div className="container center" style={{ maxWidth: 640 }}>
          <span className="eyebrow">Volantes de asesores</span>
          <h1 className="h2 mt-1">Abre esta página desde el panel de administración</h1>
          <p className="lead mt-2">El volante solo se genera para asesores activos dados de alta en el panel, con el botón "Volante".</p>
        </div>
      </section>
    );
  }

  const mensaje = m.mensaje(url);
  const copiar = async () => {
    try {
      await navigator.clipboard.writeText(url);
      setCopiado(true);
      setTimeout(() => setCopiado(false), 2000);
    } catch { prompt('Copia el enlace:', url); }
  };
  const descargar = async () => {
    const blob = await dibujarVolante(m, url, asesor);
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = archivo;
    a.click();
    setTimeout(() => URL.revokeObjectURL(a.href), 5000);
  };
  const compartir = async () => {
    const blob = await dibujarVolante(m, url, asesor);
    try {
      await navigator.share({ files: [new File([blob], archivo, { type: 'image/png' })], text: mensaje });
    } catch { /* se canceló */ }
  };
  const contacto = formatoCelular(asesor.cel);

  return (
    <section className="section vend">
      <div className="container vend-grid">
        <div className="vend-panel">
          <span className="eyebrow">Volante del asesor</span>
          <h1 className="h2 mt-1">{asesor.nombre}</h1>
          <p className="lead mt-2" style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
            <BadgeCheck size={20} style={{ color: 'var(--ok)' }} /> Asesor activo · WhatsApp {contacto} · código <strong>{asesor.codigo}</strong>
          </p>
          <p className="small muted mt-1">Para cambiar el nombre o el celular, edítalo en el panel; el volante se actualiza solo.</p>

          {marcasDisponibles.length > 1 && (
            <div className="chips mt-3" role="tablist" aria-label="Marca">
              <button type="button" role="tab" aria-selected={clave === 'hogar'} className="chip" onClick={() => setElegida('hogar')}>Comunícalo Hogar</button>
              <button type="button" role="tab" aria-selected={clave === 'maxvision'} className="chip chip-mx" onClick={() => setElegida('maxvision')}>MAXVISION</button>
            </div>
          )}

          <div className="vend-acciones mt-3">
            <button type="button" className={`btn btn-lg ${clave === 'maxvision' ? 'btn-mx' : 'btn-primary'}`} onClick={() => setGrande(true)}>
              <QrCode size={20} /> Mostrar QR para escanear
            </button>
            {puedeCompartir && (
              <button type="button" className="btn btn-outline" onClick={compartir}><Share2 size={18} /> Compartir imagen</button>
            )}
            <button type="button" className="btn btn-outline" onClick={descargar}><Download size={18} /> Descargar imagen</button>
            <button type="button" className="btn btn-outline" onClick={() => print()}><Printer size={18} /> Imprimir volante</button>
            <a className="btn btn-wa" href={`https://wa.me/52${asesor.cel}?text=${encodeURIComponent(`Hola ${asesor.nombre}, este es tu volante de ${m.nombre}. Tu enlace para compartir con clientes: ${url}`)}`} target="_blank" rel="noopener noreferrer">
              <WhatsAppIcon size={18} /> Enviar enlace al asesor
            </a>
          </div>

          <div className="vend-enlace mt-2">
            <code>{url.replace('https://', '')}</code>
            <button type="button" className="btn btn-outline btn-sm" onClick={copiar}>
              {copiado ? <><Check size={16} /> Copiado</> : <><Copy size={16} /> Copiar enlace</>}
            </button>
          </div>

          <ol className="vend-pasos mt-3">
            <li>Descarga la imagen o imprime el volante y entrégaselo al asesor.</li>
            <li>El cliente escanea el QR: la página le muestra al asesor como verificado y su WhatsApp le llega directo a él.</li>
            <li>Ventas recibe cada solicitud por correo con el nombre del asesor; las visitas y los leads se ven en el panel.</li>
            <li>Si el asesor deja de trabajar con ustedes, desactívalo en el panel: su QR deja de mostrarlo.</li>
          </ol>
        </div>

        {/* Volante: lo que se imprime (ver @media print) */}
        <article className={`volante volante--${clave}`} aria-label="Volante para imprimir">
          <div className="volante-foto">
            <img {...imgResp(m.foto, 'contenido')} alt="" className="volante-foto-img" />
            <img className="volante-logo" src={m.logo} alt={m.nombre} height={56} />
          </div>
          <h2 className="volante-titulo">{m.titulo}</h2>
          <p className="volante-precio"><small>desde</small> <strong>{formatoPrecio(m.precio)}</strong> <small>al mes</small></p>
          <div className="volante-cuerpo">
            <ul className="volante-puntos">
              {m.puntos.map((p) => <li key={p}><CheckCircle2 size={18} /> {p}</li>)}
            </ul>
            <div className="volante-qr">
              <CodigoQR texto={url} etiqueta={`Código QR a ${url}`} />
              <strong>Escanea y cotiza</strong>
              <span>en 1 minuto</span>
            </div>
          </div>
          <div className="volante-pie">
            <p><span>Cobertura</span>{m.zonas}</p>
            <p className="volante-asesor">Tu asesor: {asesor.nombre}</p>
            <p className="volante-wa"><WhatsAppIcon size={20} /> {contacto}</p>
            <p className="volante-contacto">{url.replace('https://', '').replace(/\?.*/, '')}</p>
          </div>
          <p className="volante-verifica">{AVISO_VERIFICA}</p>
        </article>
      </div>

      {grande && (
        <div className="qr-pantalla" role="dialog" aria-modal="true" aria-label="Código QR para escanear" onClick={() => setGrande(false)}>
          <button type="button" className="qr-cerrar" aria-label="Cerrar" onClick={() => setGrande(false)}><X size={26} /></button>
          <img src={m.logo} alt={m.nombre} height={48} />
          <CodigoQR texto={url} etiqueta={`Código QR a ${url}`} />
          <p className="h3">Escanea con la cámara de tu celular</p>
          <p className="muted">Tu asesor: {asesor.nombre} · WhatsApp {contacto}</p>
        </div>
      )}
    </section>
  );
}
