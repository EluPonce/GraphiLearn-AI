import React, { useEffect, useState } from 'react';
import axios from 'axios';
import {
  Activity,
  AlertTriangle,
  ArrowRight,
  CheckCircle2,
  ChevronRight,
  FileText,
  GraduationCap,
  Layers,
  RefreshCw,
  School,
  ShieldAlert,
  Sparkles,
  TrendingUp,
  UserCheck,
  Users,
} from 'lucide-react';
import { primerMensaje, textoNivel } from '../utils/evaluacion';

export default function DashboardView({ setCurrentView, user, onOpenStudent }) {
  const isAdmin = user?.rol === 'administrador';
  const isDirection = user?.rol === 'direccion';
  const isInstitutional = isAdmin || isDirection;

  const [data, setData] = useState({
    loading: true,
    error: '',
    stats: null,
    alertas: [],
    cursos: [],
  });

  const loadDashboard = async () => {
    setData(prev => ({ ...prev, loading: true, error: '' }));
    try {
      const res = await axios.get('/api/v1/dashboard');
      setData({
        loading: false,
        error: '',
        stats: res.data?.stats || null,
        alertas: res.data?.alertas || [],
        cursos: res.data?.cursos || [],
      });
    } catch (err) {
      setData(prev => ({
        ...prev,
        loading: false,
        error: primerMensaje(err, 'No fue posible cargar las métricas institucionales.'),
      }));
    }
  };

  useEffect(() => {
    loadDashboard();
  }, [user?.rol]);

  const { loading, error, stats, alertas, cursos } = data;

  const totalEstudiantes = stats?.total_estudiantes ?? stats?.estudiantes ?? 0;
  const totalCursos = stats?.total_cursos ?? stats?.cursos ?? 0;
  const totalDocentes = stats?.total_docentes ?? 1;
  const totalValoraciones = stats?.total_valoraciones ?? stats?.valoraciones ?? 0;

  const conteoS = stats?.conteos?.S ?? 0;
  const conteoED = stats?.conteos?.ED ?? 0;
  const conteoNA = stats?.conteos?.NA ?? 0;
  const pctS = stats?.porcentajes?.S ?? 0;
  const pctED = stats?.porcentajes?.ED ?? 0;
  const pctNA = stats?.porcentajes?.NA ?? 0;

  const totalEvaluadosConSello = conteoS + conteoED + conteoNA;
  const totalAlertas = alertas.length;
  const totalAlertasAltas = alertas.filter(a => a.prioridad === 'alta').length;

  return (
    <div className="space-y-6 animate-in fade-in duration-300 pb-10">
      {/* Header Institucional */}
      <header className="relative overflow-hidden rounded-3xl bg-gradient-to-r from-teal-800 via-teal-700 to-emerald-700 p-6 sm:p-8 text-white shadow-xl">
        <div className="absolute -right-10 -bottom-10 opacity-10 pointer-events-none">
          <School size={280} />
        </div>
        <div className="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
          <div className="max-w-2xl">
            <span className="inline-flex items-center gap-2 rounded-full bg-white/20 backdrop-blur-xs px-3.5 py-1 text-xs font-semibold tracking-wide uppercase">
              <School size={14} className="text-emerald-200" />
              GraphiLearn AI · Nivel Inicial
            </span>
            <h1 className="mt-3 text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight">
              {isAdmin ? 'Dashboard Institucional de Dirección' : `Bienvenida, ${user?.nombre || 'Docente'}`}
            </h1>
            <p className="mt-2 text-sm sm:text-base text-teal-100 leading-relaxed">
              {isAdmin
                ? 'Monitoreo consolidado del desarrollo grafomotor y detección temprana de niños que requieren intervención pedagógica.'
                : 'Resumen pedagógico de tus aulas, estado de avance y seguimiento a estudiantes.'}
            </p>
          </div>

          <div className="flex flex-wrap gap-2.5">
            <button
              type="button"
              onClick={() => setCurrentView('reports')}
              className="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-teal-800 shadow-sm hover:bg-teal-50 transition active:scale-95"
            >
              <FileText size={17} />
              Informes y Alertas
            </button>
            <button
              type="button"
              onClick={() => setCurrentView('courses')}
              className="inline-flex items-center gap-2 rounded-xl border border-white/40 bg-teal-900/30 backdrop-blur-xs px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-900/50 transition active:scale-95"
            >
              <GraduationCap size={17} />
              Cursos y Aulas
            </button>
          </div>
        </div>
      </header>

      {/* Alerta de Error si ocurre */}
      {error && (
        <div role="alert" className="flex items-center justify-between gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
          <span>{error}</span>
          <button
            type="button"
            onClick={loadDashboard}
            className="inline-flex items-center gap-1.5 rounded-lg border border-rose-300 bg-white px-3 py-1.5 font-semibold text-rose-700 hover:bg-rose-50"
          >
            <RefreshCw size={14} /> Reintentar
          </button>
        </div>
      )}

      {/* Tarjetas de Métricas Principales */}
      <section aria-label="Métricas institucionales" className="grid grid-cols-2 lg:grid-cols-4 gap-4">
        {/* Total Estudiantes */}
        <div className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs hover:shadow-md transition">
          <div className="flex items-center justify-between">
            <span className="text-xs font-bold uppercase tracking-wider text-slate-500">Estudiantes</span>
            <span className="rounded-xl bg-teal-50 p-2 text-teal-700">
              <Users size={20} />
            </span>
          </div>
          <p className="mt-3 text-3xl font-black text-slate-900 tabular-nums">
            {loading ? '…' : totalEstudiantes}
          </p>
          <p className="mt-1 text-xs text-slate-500">Inscritos en nivel inicial</p>
        </div>

        {/* Cursos y Aulas */}
        <div className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs hover:shadow-md transition">
          <div className="flex items-center justify-between">
            <span className="text-xs font-bold uppercase tracking-wider text-slate-500">Cursos Activos</span>
            <span className="rounded-xl bg-indigo-50 p-2 text-indigo-700">
              <GraduationCap size={20} />
            </span>
          </div>
          <p className="mt-3 text-3xl font-black text-slate-900 tabular-nums">
            {loading ? '…' : totalCursos}
          </p>
          <p className="mt-1 text-xs text-slate-500">Kínder y Pre-Kínder</p>
        </div>

        {/* Docentes o Evaluaciones */}
        {isAdmin ? (
          <div className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs hover:shadow-md transition">
            <div className="flex items-center justify-between">
              <span className="text-xs font-bold uppercase tracking-wider text-slate-500">Plantel Docente</span>
              <span className="rounded-xl bg-sky-50 p-2 text-sky-700">
                <UserCheck size={20} />
              </span>
            </div>
            <p className="mt-3 text-3xl font-black text-slate-900 tabular-nums">
              {loading ? '…' : totalDocentes}
            </p>
            <p className="mt-1 text-xs text-slate-500">Educadoras registradas</p>
          </div>
        ) : (
          <div className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs hover:shadow-md transition">
            <div className="flex items-center justify-between">
              <span className="text-xs font-bold uppercase tracking-wider text-slate-500">Ejercicios Valorados</span>
              <span className="rounded-xl bg-sky-50 p-2 text-sky-700">
                <CheckCircle2 size={20} />
              </span>
            </div>
            <p className="mt-3 text-3xl font-black text-slate-900 tabular-nums">
              {loading ? '…' : totalValoraciones}
            </p>
            <p className="mt-1 text-xs text-slate-500">Trazos completados</p>
          </div>
        )}

        {/* Alertas Tempranas (Semáforo Rojo) */}
        <div className={`rounded-2xl border p-5 shadow-xs hover:shadow-md transition ${
          totalAlertas > 0 ? 'border-rose-300 bg-rose-50/50' : 'border-emerald-200 bg-emerald-50/40'
        }`}>
          <div className="flex items-center justify-between">
            <span className={`text-xs font-bold uppercase tracking-wider ${
              totalAlertas > 0 ? 'text-rose-700' : 'text-emerald-700'
            }`}>
              Niños Requieren Apoyo
            </span>
            <span className={`rounded-xl p-2 ${
              totalAlertas > 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'
            }`}>
              <ShieldAlert size={20} />
            </span>
          </div>
          <p className={`mt-3 text-3xl font-black tabular-nums ${
            totalAlertas > 0 ? 'text-rose-700' : 'text-emerald-700'
          }`}>
            {loading ? '…' : totalAlertas}
          </p>
          <p className="mt-1 text-xs text-slate-600">
            {totalAlertasAltas > 0 ? `${totalAlertasAltas} con prioridad alta (≥2 NA)` : 'Evaluación grafomotora'}
          </p>
        </div>
      </section>

      {/* Semáforo Institucional Oficial de Bolivia */}
      <section className="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs">
        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <div>
            <h2 className="text-lg font-bold text-slate-900 flex items-center gap-2">
              <TrendingUp size={20} className="text-teal-600" />
              Semáforo Pedagógico Institucional
            </h2>
            <p className="text-xs text-slate-500 mt-0.5">
              Escala Oficial del Nivel Inicial: Satisfactorio (S) · En Desarrollo (ED) · Necesita Apoyo (NA).
            </p>
          </div>
          <span className="text-xs font-medium text-slate-500">
            Total trazos calificados: <strong>{totalEvaluadosConSello}</strong>
          </span>
        </div>

        {/* Barra de Distribución Porcentual */}
        <div className="mt-4 h-5 w-full overflow-hidden rounded-full bg-slate-100 flex p-0.5 shadow-inner">
          {totalEvaluadosConSello === 0 ? (
            <div className="w-full h-full flex items-center justify-center text-[10px] text-slate-400 font-medium">
              Aún no se han registrado valoraciones en el sistema
            </div>
          ) : (
            <>
              {pctS > 0 && (
                <div
                  style={{ width: `${pctS}%` }}
                  title={`Satisfactorio: ${pctS}% (${conteoS})`}
                  className="bg-emerald-500 h-full first:rounded-l-full last:rounded-r-full transition-all duration-500"
                />
              )}
              {pctED > 0 && (
                <div
                  style={{ width: `${pctED}%` }}
                  title={`En Desarrollo: ${pctED}% (${conteoED})`}
                  className="bg-amber-400 h-full first:rounded-l-full last:rounded-r-full transition-all duration-500"
                />
              )}
              {pctNA > 0 && (
                <div
                  style={{ width: `${pctNA}%` }}
                  title={`Necesita Apoyo: ${pctNA}% (${conteoNA})`}
                  className="bg-rose-500 h-full first:rounded-l-full last:rounded-r-full transition-all duration-500"
                />
              )}
            </>
          )}
        </div>

        {/* Desglose de los 3 Estados */}
        <div className="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div className="flex items-center gap-3 rounded-xl border border-emerald-100 bg-emerald-50/60 p-3.5">
            <span className="flex h-3.5 w-3.5 rounded-full bg-emerald-500 ring-4 ring-emerald-100" />
            <div>
              <p className="text-xs font-bold text-emerald-900">Satisfactorio (S)</p>
              <p className="text-lg font-black text-emerald-800">{loading ? '…' : `${conteoS} trazos`} <span className="text-xs font-normal text-emerald-700">({pctS}%)</span></p>
              <p className="text-[11px] text-emerald-700">Control motor acorde a su edad.</p>
            </div>
          </div>

          <div className="flex items-center gap-3 rounded-xl border border-amber-100 bg-amber-50/60 p-3.5">
            <span className="flex h-3.5 w-3.5 rounded-full bg-amber-400 ring-4 ring-amber-100" />
            <div>
              <p className="text-xs font-bold text-amber-900">En Desarrollo (ED)</p>
              <p className="text-lg font-black text-amber-800">{loading ? '…' : `${conteoED} trazos`} <span className="text-xs font-normal text-amber-700">({pctED}%)</span></p>
              <p className="text-[11px] text-amber-700">Progreso normal con práctica guiada.</p>
            </div>
          </div>

          <div className="flex items-center gap-3 rounded-xl border border-rose-100 bg-rose-50/60 p-3.5">
            <span className="flex h-3.5 w-3.5 rounded-full bg-rose-500 ring-4 ring-rose-100" />
            <div>
              <p className="text-xs font-bold text-rose-900">Necesita Apoyo (NA)</p>
              <p className="text-lg font-black text-rose-800">{loading ? '…' : `${conteoNA} trazos`} <span className="text-xs font-normal text-rose-700">({pctNA}%)</span></p>
              <p className="text-[11px] text-rose-700">Prioridad para intervención psicomotriz.</p>
            </div>
          </div>
        </div>
      </section>

      {/* SECCIÓN CRÍTICA: NIÑOS QUE NECESITAN APOYO (ALERTAS PEDAGÓGICAS) */}
      <section className="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs">
        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
          <div>
            <div className="flex items-center gap-2">
              <span className="flex h-3 w-3 rounded-full bg-rose-500 animate-pulse" />
              <h2 className="text-lg font-bold text-slate-900">
                Atención Pedagógica Requerida (Niños en Alerta)
              </h2>
            </div>
            <p className="text-xs text-slate-500 mt-1">
              Listado directo para la Dirección: niños con ejercicios calificados en "Necesita Apoyo" para toma de decisiones oportunas.
            </p>
          </div>
          <button
            type="button"
            onClick={() => setCurrentView('reports')}
            className="text-xs font-bold text-teal-700 hover:text-teal-800 inline-flex items-center gap-1"
          >
            Ver todos los informes <ChevronRight size={15} />
          </button>
        </div>

        {alertas.length === 0 ? (
          <div className="py-8 text-center">
            <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 mb-3">
              <CheckCircle2 size={24} />
            </div>
            <h3 className="text-sm font-bold text-slate-800">Sin alertas pedagógicas registradas</h3>
            <p className="text-xs text-slate-500 mt-1 max-w-md mx-auto">
              Todos los estudiantes evaluados hasta ahora se encuentran en niveles Satisfactorio o En Desarrollo.
            </p>
          </div>
        ) : (
          <div className="mt-4 overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-xs font-bold uppercase text-slate-500 bg-slate-50/70">
                  <th className="py-3 px-4 rounded-l-xl">Estudiante</th>
                  <th className="py-3 px-4">Aula / Nivel</th>
                  <th className="py-3 px-4">Docente Asignada</th>
                  <th className="py-3 px-4 text-center">Ejercicios en NA</th>
                  <th className="py-3 px-4 text-center">Nivel de Prioridad</th>
                  <th className="py-3 px-4 text-right rounded-r-xl">Acción</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {alertas.map((item) => (
                  <tr key={item.id} className="hover:bg-slate-50/80 transition-colors">
                    <td className="py-3.5 px-4 font-semibold text-slate-900">
                      <div className="flex items-center gap-2.5">
                        <span className="flex h-8 w-8 items-center justify-center rounded-full bg-rose-100 text-rose-700 text-xs font-bold">
                          {item.nombre.charAt(0).toUpperCase()}
                        </span>
                        <div>
                          <span>{item.nombre}</span>
                          <span className="block text-[11px] font-normal text-slate-400">ID #{item.id}</span>
                        </div>
                      </div>
                    </td>
                    <td className="py-3.5 px-4 text-slate-600">
                      <span className="font-medium text-slate-800">{item.curso}</span>
                      {item.nivel && (
                        <span className="block text-xs text-slate-400">{textoNivel(item.nivel)}</span>
                      )}
                    </td>
                    <td className="py-3.5 px-4 text-slate-600 text-xs">
                      {item.docente}
                    </td>
                    <td className="py-3.5 px-4 text-center font-bold text-rose-700">
                      <span className="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-0.5 text-xs">
                        <AlertTriangle size={12} />
                        {item.cantidad_na} {item.cantidad_na === 1 ? 'ejercicio' : 'ejercicios'}
                      </span>
                    </td>
                    <td className="py-3.5 px-4 text-center">
                      {item.prioridad === 'alta' ? (
                        <span className="inline-flex items-center rounded-md bg-rose-600 px-2.5 py-1 text-[11px] font-bold text-white shadow-xs">
                          Prioridad Alta (≥2 NA)
                        </span>
                      ) : (
                        <span className="inline-flex items-center rounded-md bg-amber-100 px-2.5 py-1 text-[11px] font-bold text-amber-800">
                          Seguimiento (1 NA)
                        </span>
                      )}
                    </td>
                    <td className="py-3.5 px-4 text-right">
                      <button
                        type="button"
                        onClick={() => {
                          if (onOpenStudent) {
                            onOpenStudent(item.id, { id: item.curso_id, nombre: item.curso });
                          } else {
                            setCurrentView('reports');
                          }
                        }}
                        className="inline-flex items-center gap-1.5 rounded-lg border border-teal-300 bg-teal-50 px-3 py-1.5 text-xs font-bold text-teal-800 hover:bg-teal-100 transition active:scale-95"
                      >
                        Ver Ficha
                        <ArrowRight size={13} />
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>

      {/* Resumen de Aulas y Cursos */}
      <section className="space-y-4">
        <div className="flex items-center justify-between">
          <h2 className="text-lg font-bold text-slate-900 flex items-center gap-2">
            <GraduationCap size={20} className="text-teal-600" />
            Estado General de Aulas y Cursos
          </h2>
          <button
            type="button"
            onClick={() => setCurrentView('courses')}
            className="text-xs font-bold text-teal-700 hover:text-teal-800 inline-flex items-center gap-1"
          >
            Administrar aulas <ChevronRight size={15} />
          </button>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          {cursos.map((c) => (
            <div key={c.id} className="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs flex flex-col justify-between hover:border-teal-300 transition">
              <div>
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <h3 className="font-extrabold text-slate-900 text-base">{c.nombre}</h3>
                    <p className="text-xs text-slate-500 mt-0.5">{textoNivel(c.nivel)} · Gestión {c.gestion || '2026'}</p>
                  </div>
                  <span className="rounded-lg bg-teal-50 px-2 py-1 text-xs font-bold text-teal-800">
                    T{c.trimestre_actual}
                  </span>
                </div>

                <div className="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                  <span>Docente: <strong>{c.docente}</strong></span>
                  <span><strong>{c.total_estudiantes}</strong> alumnos</span>
                </div>

                {/* Barra de progreso de valoraciones del curso */}
                <div className="mt-3">
                  <div className="flex justify-between text-[11px] font-medium text-slate-500 mb-1">
                    <span>Avance de Evaluación</span>
                    <span className="font-bold text-slate-700">{c.progreso_porcentaje}%</span>
                  </div>
                  <div className="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                    <div
                      className="h-full bg-teal-600 rounded-full transition-all duration-300"
                      style={{ width: `${Math.min(100, c.progreso_porcentaje)}%` }}
                    />
                  </div>
                </div>

                {/* Mini semáforo del curso */}
                <div className="mt-3 flex items-center justify-between gap-1 text-[11px] bg-slate-50 p-2 rounded-lg">
                  <span className="text-emerald-700 font-bold">🟢 S: {c.conteo_s}</span>
                  <span className="text-amber-700 font-bold">🟡 ED: {c.conteo_ed}</span>
                  <span className="text-rose-700 font-bold">🔴 NA: {c.conteo_na}</span>
                </div>
              </div>

              <div className="mt-4 pt-3 border-t border-slate-100 flex items-center justify-end">
                <button
                  type="button"
                  onClick={() => setCurrentView('reports')}
                  className="inline-flex items-center gap-1 text-xs font-bold text-teal-700 hover:text-teal-800"
                >
                  Abrir Informe de Aula <ChevronRight size={14} />
                </button>
              </div>
            </div>
          ))}
        </div>
      </section>

      {/* Accesos Rápidos de Gestión Administrativa */}
      {isAdmin && (
        <section className="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
          <button
            type="button"
            onClick={() => setCurrentView('teachers')}
            className="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-5 text-left hover:border-teal-400 hover:shadow-xs transition"
          >
            <div>
              <strong className="block text-slate-900 font-bold">Gestión de Docentes</strong>
              <span className="text-xs text-slate-500">Asignar educadoras a los cursos</span>
            </div>
            <ArrowRight size={18} className="text-teal-600" />
          </button>

          <button
            type="button"
            onClick={() => setCurrentView('students')}
            className="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-5 text-left hover:border-teal-400 hover:shadow-xs transition"
          >
            <div>
              <strong className="block text-slate-900 font-bold">Estudiantes y Matrículas</strong>
              <span className="text-xs text-slate-500">Importar nóminas Excel / CSV</span>
            </div>
            <ArrowRight size={18} className="text-teal-600" />
          </button>

          <button
            type="button"
            onClick={() => setCurrentView('exercises')}
            className="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-5 text-left hover:border-teal-400 hover:shadow-xs transition"
          >
            <div>
              <strong className="block text-slate-900 font-bold">Catálogo de Ejercicios</strong>
              <span className="text-xs text-slate-500">Líneas, círculos, zigzag, espiral</span>
            </div>
            <ArrowRight size={18} className="text-teal-600" />
          </button>
        </section>
      )}
    </div>
  );
}
