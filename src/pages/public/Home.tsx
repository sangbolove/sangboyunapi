import { Link } from 'react-router-dom'

export default function HomePage() {
  return (
    <div className="min-h-screen flex flex-col items-center justify-center bg-gradient-to-br from-primary/15 via-surface to-muted">
      <div className="max-w-2xl text-center space-y-6 p-6">
        <h1 className="text-4xl sm:text-5xl font-bold text-slate-800">
          D1 数字运营中台
        </h1>
        <p className="text-lg text-slate-500">
          通过统一导航壳整合后台能力，提供高度定制的权限管理与实时可视化洞察。
        </p>
        <div className="flex flex-col sm:flex-row gap-3 justify-center">
          <Link
            to="/login"
            className="inline-flex items-center justify-center px-6 py-3 rounded-lg bg-primary text-white font-medium shadow-md hover:bg-primary/90"
          >
            登录后台
          </Link>
          <a
            className="inline-flex items-center justify-center px-6 py-3 rounded-lg border border-border text-slate-600 hover:border-primary/60 hover:text-primary"
            href="#"
          >
            联系我们
          </a>
        </div>
      </div>
    </div>
  )
}
