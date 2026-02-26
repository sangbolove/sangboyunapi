export default function DashboardPage() {
  return (
    <div className="space-y-6">
      <header>
        <h1 className="text-2xl font-semibold text-slate-800">总览面板</h1>
        <p className="text-sm text-slate-500 mt-1">
          快速浏览系统关键数据指标与实时动态。
        </p>
      </header>

      <section className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        {[
          { label: '本月新增用户', value: '1,280', trend: '+18%' },
          { label: '活跃会话', value: '6,542', trend: '+8%' },
          { label: '内容发布量', value: '862', trend: '+12%' },
          { label: '待处理工单', value: '37', trend: '-5%' },
        ].map((card) => (
          <article
            key={card.label}
            className="rounded-2xl bg-surface border border-border p-6 shadow-sm hover:shadow-md transition-shadow"
          >
            <p className="text-sm text-slate-500">{card.label}</p>
            <p className="text-3xl font-semibold text-slate-800 mt-3">
              {card.value}
            </p>
            <p className="text-xs mt-4 text-primary">{card.trend} 环比增长</p>
          </article>
        ))}
      </section>

      <section className="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <article className="xl:col-span-2 rounded-2xl bg-surface border border-border p-6">
          <h2 className="text-lg font-medium text-slate-700">访问趋势</h2>
          <div className="mt-4 h-64 rounded-xl bg-gradient-to-r from-primary/10 to-primary/5" />
        </article>
        <article className="rounded-2xl bg-surface border border-border p-6">
          <h2 className="text-lg font-medium text-slate-700">最新动态</h2>
          <ul className="mt-4 space-y-4 text-sm text-slate-600">
            <li>• 14:20 发布 2024 Q4 运营策略</li>
            <li>• 13:05 新增 5 位企业管理员</li>
            <li>• 11:40 完成内容审核流程优化</li>
            <li>• 10:12 系统安全扫描一切正常</li>
          </ul>
        </article>
      </section>
    </div>
  )
}
