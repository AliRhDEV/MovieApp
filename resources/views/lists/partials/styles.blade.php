<style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #111827; color: #f9fafb; font: 16px Arial, sans-serif; }
    .container { max-width: 1100px; margin: auto; padding: 32px 20px; }
    h1 { margin: 0 0 8px; }
    .subtitle, .meta { color: #9ca3af; }
    .subtitle { margin: 0 0 24px; }
    .meta { font-size: 14px; margin: 0 0 6px; }
    .message { background: #1f2937; padding: 16px; border-radius: 8px; margin-bottom: 20px; }
    .message.success { color: #bbf7d0; }
    .message.error { color: #fecaca; }
    .header-row { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 14px; margin-bottom: 20px; }
    .button { display: inline-block; padding: 10px 16px; border: 0; border-radius: 6px; background: #dc2626; color: #fff; font-weight: bold; text-decoration: none; cursor: pointer; font-size: 15px; }
    .button:hover { background: #b91c1c; }
    .button.secondary { background: #374151; }
    .button.secondary:hover { background: #4b5563; }
    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; }
    .card { background: #1f2937; border-radius: 12px; padding: 18px; }
    .card h2 { margin: 0 0 6px; font-size: 20px; }
    .card h2 a { color: #f9fafb; text-decoration: none; }
    .card h2 a:hover { text-decoration: underline; }
    .card p { color: #d1d5db; }
    .badge { display: inline-block; font-size: 12px; font-weight: bold; padding: 3px 9px; border-radius: 999px; margin-left: 6px; vertical-align: middle; }
    .badge.public { background: #065f46; color: #d1fae5; }
    .badge.private { background: #4b5563; color: #e5e7eb; }
    .actions { display: flex; flex-wrap: wrap; gap: 10px; }
    .actions form { margin: 0; }
    form.panel { background: #1f2937; border-radius: 12px; padding: 22px; max-width: 640px; }
    label { display: block; font-weight: bold; margin: 0 0 6px; }
    input[type=text], textarea { width: 100%; padding: 11px; border: 1px solid #9ca3af; border-radius: 6px; font: inherit; }
    textarea { min-height: 110px; resize: vertical; }
    .field { margin-bottom: 18px; }
    .checkbox { display: flex; gap: 10px; align-items: center; font-weight: normal; }
    .hint { color: #9ca3af; font-size: 13px; margin-top: 4px; }
    .field-error { color: #fecaca; font-size: 14px; margin-top: 4px; }
    .movies { display: grid; gap: 14px; }
    .movie { display: flex; gap: 16px; background: #1f2937; border-radius: 12px; padding: 14px; align-items: flex-start; }
    .movie .poster { width: 80px; flex: none; border-radius: 8px; }
    .movie .no-poster { width: 80px; height: 120px; flex: none; display: grid; place-items: center; background: #374151; border-radius: 8px; color: #9ca3af; font-size: 12px; text-align: center; }
    .movie .info { flex: 1; min-width: 0; }
    .movie h3 { margin: 0 0 6px; }
    .movie h3 a { color: #f9fafb; text-decoration: none; }
    .movie h3 a:hover { text-decoration: underline; }
    .back { color: #fca5a5; text-decoration: none; display: inline-block; margin-bottom: 18px; }
    footer { color: #9ca3af; font-size: 12px; margin-top: 45px; }
</style>
