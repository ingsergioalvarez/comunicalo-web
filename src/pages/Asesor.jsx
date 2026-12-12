import React, { useState } from 'react';
import { BadgeCheck, Phone, ShieldCheck, AlertTriangle, CheckCircle2, MapPin, ArrowRight } from 'lucide-react';
import { Link, useRouter } from '../router';
import { WhatsAppIcon } from '../components/Icon';
import { SectionHead, PlanCard } from '../components/ui';
import ListaPlanes from '../components/ListaPlanes';
import FormHogar from '../components/FormHogar';
import FormMaxvision from '../components/FormMaxvision';
import useAsesor from '../components/useAsesor';
import { whatsappAsesor, formatoCelular } from '../data/site';
import { OFERTA_ASESOR, marcasDeAsesor } from '../data/ofertaAsesor';
import { ZONAS_HOGAR, PLANES_HOGAR_DEFAULT, PLANES_MAXICOM, PLANES_TRIPLE_PLAY, PLAN_TV, formatoPrecio } from '../data/planes';
import { imgResp } from '../imagenes';

// Landing del asesor: a donde lleva el QR de su volante (/asesor?a=CODIGO&m=hogar|maxvision).
// El código lo valida el servidor (verificarAsesorDeUrl en data/site.js): solo aparecen asesores activos
// dados de alta en /admin. Muestra al asesor como verificado, la oferta de su marca y el formulario;
// el WhatsApp del formulario y de las tarjetas va directo al asesor y el lead se guarda con su nombre.

const iniciales = (nombre) => nombre.split(' ').filter(Boolean).slice(0, 2).map((p) => p[0]).join('').toUpperCase();

function TarjetaAsesor({ asesor, mx }) {
  return (
    <div className={`asesor-card${mx ? ' asesor-card--mx' : ''}`}>
      <div className="asesor-card-head">
        <span className="asesor-avatar" aria-hidden="true">{iniciales(asesor.nombre)}</span>
        <div>
          <p className="asesor-card-eyebrow">Tu asesor</p>
          <p className="asesor-card-nombre">{asesor.nombre}</p>
          <p className="asesor-verificado"><BadgeCheck size={18} aria-hidden="true" /> Asesor verificado por Comunícalo</p>
        </div>
      </div>
      <p className="small muted">Escríbeme y te ayudo a elegir tu paquete, confirmar cobertura y agendar tu instalación.</p>
      <div className="asesor-card-acciones">
        <a className="btn btn-wa btn-lg" href={whatsappAsesor(asesor)} target="_blank" rel="noopener noreferrer">
          <WhatsAppIcon size={20} /> WhatsApp {formatoCelular(asesor.cel)}
        </a>
        <a className="btn btn-outline" href={`tel:+52${asesor.tel || asesor.cel}`}><Phone size={18} /> Llamar {asesor.tel && asesor.tel !== asesor.cel ? formatoCelular(asesor.tel) : ''}</a>
      </div>
    </div>
  );
}

function PaquetesHogar({ zonaId, setZonaId, onElegir }) {
  const [tvs, setTvs] = useState(0);
  const zona = ZONAS_HOGAR.find((z) => z.id === zonaId);
  const conTv = !!zona?.planesTv && tvs > 0;
  const lista = conTv ? zona.planesTv.filter((p) => p.tvs === tvs) : (zona?.planes || PLANES_HOGAR_DEFAULT);
  const destacadoId = lista[1]?.id;
  const planes = lista.map((p) => ({ ...p, destacado: p.id === destacadoId, badge: p.id === destacadoId ? 'Más popular' : undefined }));
  const estados = [...new Set(ZONAS_HOGAR.map((z) => z.estado))];

  return (
    <>
      <div className="asesor-zona">
        <label htmlFor="asesor-zona" className="asesor-zona-label"><MapPin size={18} aria-hidden="true" /> ¿En qué municipio vives?</label>
        <select id="asesor-zona" className="select" value={zonaId} onChange={(e) => { setZonaId(e.target.value); setTvs(0); }}>
          <option value="">Selecciona tu municipio para ver tu precio</option>
          {estados.map((e) => (
            <optgroup key={e} label={e}>
              {ZONAS_HOGAR.filter((z) => z.estado === e).map((z) => (
                <option key={z.id} value={z.id}>{z.nombre}{z.planesTv ? ' · Internet + TV' : ''}</option>
              ))}
            </optgroup>
          ))}
        </select>
      </div>
      {zona?.planesTv && (
        <div className="chips mt-2" role="group" aria-label="Tipo de paquete">
          {[0, 1, 2, 3].map((n) => (
            <button key={n} type="button" className="chip" aria-pressed={tvs === n} onClick={() => setTvs(n)}>
              {n === 0 ? 'Internet + teléfono' : `Con TV · ${n} ${n === 1 ? 'televisor' : 'televisores'}`}
            </button>
          ))}
        </div>
      )}
      <div className="mt-3">
        <ListaPlanes planes={planes} tv={conTv} precioOculto={zona ? undefined : 'asesor-zona'} onElegir={onElegir} />
      </div>
    </>
  );
}

const OFERTAS_MX = [
  { id: 'tv', label: 'Internet + teléfono + TV' },
  { id: 'internet', label: 'Internet + teléfono' },
  { id: 'solo-tv', label: 'Solo TV' },
];

function PaquetesMaxvision({ onElegir }) {
  const [oferta, setOferta] = useState('tv');
  return (
    <>
      <div className="chips" role="tablist" aria-label="Tipo de servicio">
        {OFERTAS_MX.map((o) => (
          <button key={o.id} type="button" role="tab" className="chip chip-mx" aria-selected={oferta === o.id} onClick={() => setOferta(o.id)}>{o.label}</button>
        ))}
      </div>
      <div className="mt-3">
        {oferta === 'tv' && <ListaPlanes key="tv" planes={PLANES_TRIPLE_PLAY} tv mx onElegir={onElegir} etiqueta="Paquetes Triple Play TriPP" />}
        {oferta === 'internet' && <ListaPlanes key="internet" planes={PLANES_MAXICOM} mx onElegir={onElegir} etiqueta="Planes Doble Play MaxiCom" />}
        {oferta === 'solo-tv' && (
          <div style={{ maxWidth: 420, margin: '0 auto' }}>
            <PlanCard tv onElegir={onElegir} plan={{ ...PLAN_TV, bajada: PLAN_TV.canales, destacado: true, badge: `Solo TV · ${PLAN_TV.canales} canales`, ideal: 'Programación nacional, cine, infantiles, deportes y música con decodificador digital' }} />
          </div>
        )}
      </div>
    </>
  );
}

export default function Asesor() {
  const { search } = useRouter();
  const { listo, asesor } = useAsesor();
  const marcas = marcasDeAsesor(asesor);
  const [elegida, setElegida] = useState(null);
  const clave = [elegida, new URLSearchParams(search).get('m')].find((x) => marcas.includes(x)) || marcas[0];

  // "Me interesa" en una tarjeta preselecciona el paquete (y el municipio) en el formulario y baja a él
  const [zonaId, setZonaId] = useState('');
  const [plan, setPlan] = useState('');
  const elegir = (p) => {
    setPlan(p.id);
    document.getElementById('contratar')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  };
  const cambiarMarca = (m) => { setElegida(m); setPlan(''); };

  if (!listo) {
    return (
      <section className="section">
        <div className="container center"><p className="lead">Verificando a tu asesor…</p></div>
      </section>
    );
  }

  if (!asesor) {
    return (
      <section className="section">
        <div className="container center" style={{ maxWidth: 680 }}>
          <span className="asesor-invalido-icon"><AlertTriangle size={30} aria-hidden="true" /></span>
          <h1 className="h2 mt-2">Este código no corresponde a un asesor activo</h1>
          <p className="lead mt-2">
            Puede que el volante sea antiguo o que la persona ya no trabaje con nosotros. Para contratar con seguridad,
            usa nuestros canales oficiales.
          </p>
          <div className="btn-row mt-3" style={{ justifyContent: 'center' }}>
            <Link to="/hogar" className="btn btn-primary btn-lg">Internet para tu casa</Link>
            <Link to="/maxvision" className="btn btn-mx btn-lg">MAXVISION</Link>
          </div>
        </div>
      </section>
    );
  }

  const o = OFERTA_ASESOR[clave];
  const esMx = clave === 'maxvision';

  return (
    <>
      <section className={`page-hero page-hero--foto asesor-hero${esMx ? ' mx' : ''}`}>
        <img {...imgResp(o.foto, 'portada')} alt="" className="page-hero-foto" fetchpriority="high" decoding="async" />
        <div className="container asesor-hero-grid">
          <div>
            {marcas.length > 1 && (
              <div className="chips mb-3" role="tablist" aria-label="Marca">
                {marcas.map((m) => (
                  <button key={m} type="button" role="tab" aria-selected={clave === m} className={`chip asesor-hero-chip${m === 'maxvision' ? ' chip-mx' : ''}`} onClick={() => cambiarMarca(m)}>
                    {OFERTA_ASESOR[m].nombre}
                  </button>
                ))}
              </div>
            )}
            <img className="asesor-hero-logo" src={o.logo} alt={o.nombre} height={52} />
            <h1 className="h1 mt-2">{o.titulo}</h1>
            <p className="asesor-precio"><small>desde</small> <strong>{formatoPrecio(o.precio)}</strong> <small>al mes</small></p>
            <ul className="hero-points mt-2">
              {o.puntos.map((p) => <li key={p}><CheckCircle2 size={18} /> {p}</li>)}
            </ul>
            <p className="small asesor-zonas"><MapPin size={15} aria-hidden="true" /> Cobertura: {o.zonas}</p>
            <div className="btn-row mt-3">
              <a href="#contratar" className="btn btn-accent btn-lg">Quiero contratar <ArrowRight size={18} /></a>
              <a href="#paquetes" className="btn btn-ghost-light btn-lg">Ver paquetes</a>
            </div>
          </div>
          <TarjetaAsesor asesor={asesor} mx={esMx} />
        </div>
      </section>

      <section className="section section--planes" id="paquetes">
        <div className="container">
          <SectionHead eyebrow={`Paquetes ${o.nombre}`} title="Elige el paquete para tu casa">
            Tarifas oficiales registradas ante el IFT. Prepago con recargas cada 30 días, módem WiFi incluido y sin plazo forzoso.
          </SectionHead>
          {esMx
            ? <PaquetesMaxvision key="mx" onElegir={elegir} />
            : <PaquetesHogar key="hogar" zonaId={zonaId} setZonaId={setZonaId} onElegir={elegir} />}
        </div>
      </section>

      <section className="section section--alt" id="contratar">
        <div className="container">
          <SectionHead eyebrow="Contratación" title={`Contrata con ${asesor.nombre.split(' ')[0]}`} center>
            Déjanos tus datos: validamos cobertura en tu domicilio y {asesor.nombre.split(' ')[0]} te da seguimiento hasta tu instalación.
          </SectionHead>
          <div className="split" style={{ alignItems: 'start' }}>
            <div className="stack">
              <TarjetaAsesor asesor={asesor} mx={esMx} />
              <div className="card">
                <h3 className="h4">Para contratar necesitas</h3>
                <ul className="asesor-requisitos mt-2">
                  <li><CheckCircle2 size={16} /> INE y comprobante de domicilio</li>
                  <li><CheckCircle2 size={16} /> Instalación de 5 a 10 días hábiles</li>
                  <li><CheckCircle2 size={16} /> Módem WiFi y línea telefónica incluidos</li>
                </ul>
                <p className="xs muted mt-2">
                  <ShieldCheck size={14} style={{ display: 'inline', verticalAlign: '-2px' }} /> Este asesor está registrado y activo en Comunícalo.
                  Haz tus pagos solo por los canales oficiales que aparecen en comunicalo.mx.
                </p>
              </div>
            </div>
            <div className="card">
              {esMx
                ? <FormMaxvision key="mx" planInicial={plan} />
                : <FormHogar key="hogar" zonaInicial={zonaId} planInicial={plan} titulo={`Quiero contratar con ${asesor.nombre}`} />}
            </div>
          </div>
        </div>
      </section>
    </>
  );
}
