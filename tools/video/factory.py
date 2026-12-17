#!/usr/bin/env python3
"""Xưởng video NHADATVN – dựng video dọc 1080x1920 cho tin đăng rồi (tuỳ chọn) đăng lên kênh YouTube của web.

Cách dùng (chạy trong phiên Claude Code có proxy gắn khóa trợ lý cho nhadatvn.vn):
  python3 tools/video/factory.py --list                 # xem tin chờ làm video
  python3 tools/video/factory.py --id 463 --out /tmp/v  # chỉ dựng video (không đăng)
  python3 tools/video/factory.py --auto --upload        # dựng + đăng các tin còn lượt hôm nay

Chỉ dùng tin web cho phép (tin của quản trị hoặc chủ tin đã đồng ý dùng ảnh làm video).
Không đưa SĐT/tên chủ vào video. Số liệu giá chỉ hiện khi giá không cao hơn khu vực quá 30%.
Cần: python3 (numpy, pillow, qrcode), node + playwright (Chromium có sẵn), ffmpeg.
"""
import argparse, html, json, math, os, re, shutil, subprocess, sys, time, urllib.request, wave
SITE = 'https://nhadatvn.vn'
API = SITE + '/wp-json/ndvn-agent/v1'
KEYH = 'X-Ndvn-Agent-Key: ' + os.environ.get('NDVN_AGENT_KEY', 'proxy-injected')
HERE = os.path.dirname(os.path.abspath(__file__))
CA = '/root/.ccr/ca-bundle.crt'
FPS = 30


def curl(args, timeout=120):
    r = subprocess.run(['curl', '-sS', '-m', str(timeout)] + args, capture_output=True)
    if r.returncode:
        raise RuntimeError('curl lỗi: ' + r.stderr.decode()[:300])
    return r.stdout


def api(method, path, form=None, files=None, timeout=120):
    a = ['-H', KEYH, '-X', method, API + path]
    for k, v in (form or {}).items():
        a += ['--form-string', f'{k}={v}']
    for k, v in (files or {}).items():
        a += ['-F', f'{k}=@{v}']
    out = curl(a, timeout)
    try:
        return json.loads(out)
    except Exception:
        raise RuntimeError('API trả về lạ: ' + out[:300].decode(errors='replace'))


def fetch(url, dest=None, timeout=40):
    import ssl
    ctx = ssl.create_default_context(cafile=CA) if os.path.exists(CA) else None
    req = urllib.request.Request(url, headers={'User-Agent': 'NHADATVN-video-factory/1.0'})
    data = urllib.request.urlopen(req, timeout=timeout, context=ctx).read()
    if dest:
        open(dest, 'wb').write(data)
    return data


# ---------- bản đồ ----------
def px(lat, lng, z):
    n = 256 * 2 ** z
    s = math.sin(math.radians(lat))
    return (lng + 180) / 360 * n, (0.5 - math.log((1 + s) / (1 - s)) / (4 * math.pi)) * n


def map_crop(lat, lng, z, W, H, tiles, dest):
    from PIL import Image
    cx, cy = px(lat, lng, z)
    x0, y0 = cx - W / 2, cy - H / 2
    tx0, ty0, tx1, ty1 = int(x0 // 256), int(y0 // 256), int((x0 + W) // 256), int((y0 + H) // 256)
    big = Image.new('RGB', ((tx1 - tx0 + 1) * 256, (ty1 - ty0 + 1) * 256), 'white')
    for tx in range(tx0, tx1 + 1):
        for ty in range(ty0, ty1 + 1):
            f = os.path.join(tiles, f'{z}_{tx}_{ty}.png')
            if not os.path.exists(f):
                fetch(f'{SITE}/?ndvn-tile={z}/{tx}/{ty}', f)
                time.sleep(0.08)
            try:
                big.paste(Image.open(f).convert('RGB'), ((tx - tx0) * 256, (ty - ty0) * 256))
            except Exception:
                pass
    ox, oy = int(x0 - tx0 * 256), int(y0 - ty0 * 256)
    big.crop((ox, oy, ox + W, oy + H)).save(dest)
    return {'z': z, 'src': os.path.basename(dest), 'w': W, 'h': H}


# ---------- chữ ----------
def short(s, n):
    s = re.sub(r'[ \t\r\n]+', ' ', str(s or '')).strip(' ')
    if len(s) <= n:
        return s
    s = s[:n].rsplit(' ', 1)[0].rstrip(' ,.;:-–')
    return s + '…'


def num(v):
    v = float(v or 0)
    return (f'{v:.2f}'.rstrip('0').rstrip('.')).replace('.', ',')


def money(v):
    v = float(v or 0)
    if v >= 1e9:
        return num(round(v / 1e9, 2)) + ' tỷ'
    if v >= 1e6:
        return num(round(v / 1e6, 1)) + ' triệu'
    return f'{int(v):,}'.replace(',', '.') + ' đ'


def place_short(d):
    w = re.sub(r'^Phường\s+', 'P. ', d.get('ward') or '')
    w = re.sub(r'^Xã\s+', 'Xã ', w)
    p = d.get('province') or ''
    if p in ('Hồ Chí Minh', 'Hà Nội', 'Đà Nẵng', 'Hải Phòng', 'Cần Thơ', 'Huế'):
        p = 'TP. ' + p
    return ' · '.join([x for x in (w, p) if x])


def market(page):
    """Đọc ô 'Giá thị trường khu vực' của trang tin (số liệu công khai)."""
    m = re.search(r'<section class="nd-market-widget.*?</section>', page, re.S)
    if not m:
        return None
    t = m.group(0)
    txt = lambda s: html.unescape(re.sub(r'<[^>]+>', ' ', s)).strip()
    mine = re.search(r'<div class="(?:is-land|ndvl-mine)[^"]*"><small>(.*?)</small><b>(.*?)</b>', t)
    cmp = re.search(r'<div class="ndvl-cmp"><small>(.*?)</small><b>(.*?)</b>(?:<em>(.*?)</em>)?', t)
    ver = re.search(r'<p class="nd-mw-cmp[^"]*">(.*?)</p>', t)
    if not (mine and cmp):
        return None
    v = txt(ver.group(1)) if ver else ''
    hi = re.search(r'Cao hơn\s*(\d+)%', v)
    if hi and int(hi.group(1)) > 30:
        return None  # giá cao hơn khu vực nhiều → không đưa so sánh vào video
    val = lambda s: float(re.sub(r'[^\d,]', '', s).replace(',', '.') or 0) * (1000 if 'tỷ' in s else 1)
    a, b = val(txt(mine.group(2))), val(txt(cmp.group(2)))
    if not a or not b:
        return None
    mx = max(a, b)
    return {'head': txt(mine.group(2)), 'headsub': txt(mine.group(1)),
            'bars': [['Tin này', txt(mine.group(2)), round(a / mx * 100, 1), 'linear-gradient(90deg,#00b3a4,#008e83)'],
                     [txt(cmp.group(1)), txt(cmp.group(2)), round(b / mx * 100, 1), '#9aa9b8']],
            'verdict': v, 'note': (txt(cmp.group(3)) + ' · ' if cmp.group(3) else '') + 'Tham khảo từ giá rao trên NHADATVN.VN, không phải giá giao dịch.'}


# ---------- nhạc nền (tự tổng hợp, không bản quyền) ----------
def music(path, secs, sr=44100):
    import numpy as np
    n = int(secs * sr)
    t = np.arange(n) / sr
    out = np.zeros(n)
    bpm = 96
    beat = 60 / bpm
    prog = [[60, 64, 67], [55, 59, 62], [57, 60, 64], [53, 57, 60]]  # C G Am F
    f = lambda m: 440 * 2 ** ((m - 69) / 12)
    bar = beat * 4
    for i in range(int(secs / bar) + 1):
        ch = prog[i % 4]
        s, e = int(i * bar * sr), min(n, int((i + 1) * bar * sr))
        if s >= n:
            break
        tt = t[s:e] - i * bar
        env = np.minimum(1, tt / 0.4) * np.minimum(1, (bar - tt) / 0.3)
        for m in ch:
            out[s:e] += 0.05 * env * (np.sin(2 * np.pi * f(m - 12) * tt) + 0.3 * np.sin(2 * np.pi * f(m) * tt))
        for k in range(8):  # rải hợp âm
            st = s + int(k * beat / 2 * sr)
            ln = min(int(0.45 * sr), n - st)
            if ln <= 0:
                continue
            tk = np.arange(ln) / sr
            m = ch[k % 3] + (12 if k % 4 == 3 else 0)
            out[st:st + ln] += 0.07 * np.exp(-tk * 6) * np.sin(2 * np.pi * f(m + 12) * tk)
        for k in range(4):  # nhịp nhẹ
            st = s + int(k * beat * sr)
            ln = min(int(0.18 * sr), n - st)
            if ln <= 0:
                continue
            tk = np.arange(ln) / sr
            out[st:st + ln] += 0.16 * np.exp(-tk * 22) * np.sin(2 * np.pi * (55 + 60 * np.exp(-tk * 30)) * tk)
    fade = np.minimum(1, np.minimum(t / 1.0, (secs - t) / 2.0))
    out *= fade
    out = out / (np.max(np.abs(out)) + 1e-9) * 0.5
    d = (out * 32767).astype(np.int16)
    with wave.open(path, 'w') as w:
        w.setnchannels(1); w.setsampwidth(2); w.setframerate(sr); w.writeframes(d.tobytes())


# ---------- dựng ----------
def build(d, wd):
    from PIL import Image
    import qrcode
    os.makedirs(wd, exist_ok=True)
    tiles = os.path.join(wd, 'tiles'); os.makedirs(tiles, exist_ok=True)
    imgs = []
    for i, u in enumerate([x for x in d['images'] if not re.search(r'(^|[-_/])(giayto|so-?do|so-?hong|cccd|cmnd|gcn)[-_.]|-che[.-]', x.lower())][:8]):
        try:
            f = os.path.join(wd, f'img{i}.jpg')
            raw = os.path.join(wd, f'raw{i}')
            fetch(u, raw)
            im = Image.open(raw).convert('RGB'); im.thumbnail((1600, 1600)); im.save(f, quality=90); os.remove(raw)
            imgs.append(os.path.basename(f))
        except Exception as e:
            print('  bỏ ảnh', u, e)
    if len(imgs) < 3:
        raise RuntimeError('Không tải đủ 3 ảnh')
    page = fetch(d['url']).decode('utf-8', 'replace')
    rent = 'thuê' in (d.get('transaction') or '').lower()
    lead = re.split(r'\s+tại\s+|,\s*giá\s+', d.get('lead') or '')[0].strip(' .')
    head = lead if 8 <= len(lead) <= 60 else re.sub(r'\s*[–-]\s*(giá\s*)?[\d,.]+\s*(tỷ|triệu).*$', '', d['title'], flags=re.I)
    ward = re.sub(r'^Phường\s+', 'P. ', d.get('ward') or d.get('province') or '')
    tx = (d.get('transaction') or 'Bán').strip()
    head = re.sub(r'^(Cần bán|Bán|Cho thuê|Cần thuê|Sang nhượng)\s+', '', head, flags=re.I)
    head = (head[:1].upper() + head[1:]).replace(' m²', '\u00a0m²')
    tag = ('🔑 ' if 'thuê' in tx.lower() else '🏷️ ') + tx + (' · ' + short(d['legal'], 22) if d.get('legal') else '')
    D = {'id': d['id'], 'images': imgs, 'tag': tag.upper(), 'headline': short(head, 58), 'place': place_short(d)}
    pm = re.match(r'^([\d.,]+)\s*(.+)$', d.get('price') or '')
    D['price_big'] = [pm.group(1), pm.group(2)] if pm else None
    D['sub_hook'] = short(d.get('lead') or d['title'], 110)
    cards = []
    if d.get('area'):
        cards.append(['📐', num(d['area']) + ' m²', (f"Ngang {num(d['width'])} m × dài {num(d['length'])} m" if d.get('width') and d.get('length') and abs(d['width'] * d['length'] - d['area']) <= 0.35 * d['area'] else 'Diện tích')])
    if d.get('frontage') or d.get('road_width'):
        cards.append(['🛣️', (f"Mặt tiền {num(d['frontage'])} m" if d.get('frontage') else f"Đường {num(d['road_width'])} m"), (f"Đường trước nhà rộng {num(d['road_width'])} m" if d.get('road_width') and d.get('frontage') else ('Chiều ngang mặt tiền' if d.get('frontage') else 'Đường trước nhà'))])
    if d.get('floors') or d.get('bedrooms'):
        cards.append(['🏠', ' · '.join([x for x in [(f"{int(d['floors'])} tầng" if d.get('floors') else ''), (f"{int(d['bedrooms'])} phòng ngủ" if d.get('bedrooms') else '')] if x]), 'Kết cấu'])
    if d.get('legal'):
        cards.append(['📜', short(d['legal'][:1].upper() + d['legal'][1:], 30), 'Pháp lý'])
    if d.get('price'):
        sub = 'Giá thuê' if rent else ('≈ ' + money(d['price_value'] / d['area']) + '/m²' if d.get('price_value') and d.get('area') else 'Giá chào')
        cards.append(['💰', d['price'], sub])
    D['cards'] = cards[:5]
    D['sub_spec'] = short(' · '.join(c[1] for c in cards[:4]), 110)
    caps = [short(x, 95) for x in d.get('details') or [] if len(x) > 12]
    D['photos'] = [{'src': imgs[i], 'cap': caps[(i - 2) % len(caps)] if caps else ''} for i in range(2, min(len(imgs), 6))]
    if d.get('lat') is not None and d.get('lng') is not None:
        lat, lng = d['lat'], d['lng']
        D['maps'] = [map_crop(lat, lng, z, W, H, tiles, os.path.join(wd, f'map{z}.png')) for z, W, H in [(12, 1400, 2200), (14, 1400, 2200), (16, 1600, 2400), (17, 1600, 2400)]]
        D['chips'] = [x for x in [place_short(d).replace(' · ', ', '), short(d.get('address'), 44)] if x]
        D['sub_map'] = 'Vị trí: ' + place_short(d).replace(' · ', ', ')
        pois = d.get('nearby') or []
        if len(pois) >= 3:
            cx, cy = 540, 720
            for z in (17, 16, 15, 14, 13):
                P = px(lat, lng, z)
                ok = True
                for p in pois:
                    q = px(p['lat'], p['lng'], z)
                    p['dx'], p['dy'] = round(q[0] - P[0], 1), round(q[1] - P[1], 1)
                    if abs(p['dx']) > 440 or p['dy'] < -330 or p['dy'] > 560:
                        ok = False
                if ok:
                    break
            pois = [p for p in pois if abs(p['dx']) <= 470 and -360 <= p['dy'] <= 600]
            if len(pois) >= 3:
                m = map_crop(lat, lng, z, 2200, 2400, tiles, os.path.join(wd, 'mapnb.png'))
                D['nb'] = {'src': m['src'], 'w': 2200, 'h': 2400, 'cx': cx, 'cy': cy, 'ox': 0, 'oy': 0, 'pois': pois}
                D['sub_nb'] = short('Gần ' + ', '.join(f"{p['cat'].split(' &')[0].lower()} {p['dist']}" for p in pois[:3]), 110)
    mk = None if rent else market(page)
    if mk:
        D['mkt'] = mk
        D['sub_mkt'] = short(mk['verdict'] or ('Giá khu vực: ' + mk['bars'][1][1]), 110)
    D['sub_cta'] = 'Quét mã hoặc vào nhadatvn.vn – mã tin ' + str(d['id'])
    qrcode.make(d['url'], border=1).save(os.path.join(wd, 'qr.png'))
    for c in D['cards']:
        c[1] = c[1].replace(' m²', '\u00a0m²').replace(' tỷ', '\u00a0tỷ')
    open(os.path.join(wd, 'data.js'), 'w').write('window.D=' + json.dumps(D, ensure_ascii=False) + ';')
    shutil.copy(os.path.join(HERE, 'template.html'), os.path.join(wd, 'v.html'))
    return D


def render(wd, out, workers=4):
    js = os.path.join(HERE, 'render.js')
    T = float(subprocess.run(['node', js, wd, 'len'], capture_output=True, text=True, check=True).stdout.strip())
    n = int(T * FPS)
    fr = os.path.join(wd, 'fr'); shutil.rmtree(fr, ignore_errors=True); os.makedirs(fr)
    step = math.ceil(n / workers)
    ps = [subprocess.Popen(['node', js, wd, str(a), str(min(n, a + step))]) for a in range(0, n, step)]
    for p in ps:
        if p.wait():
            raise RuntimeError('Dựng khung hình lỗi')
    music(os.path.join(wd, 'music.wav'), n / FPS)
    subprocess.run(['ffmpeg', '-y', '-loglevel', 'error', '-framerate', str(FPS), '-i', os.path.join(fr, '%05d.jpg'), '-i', os.path.join(wd, 'music.wav'),
                    '-c:v', 'libx264', '-preset', 'medium', '-crf', '25', '-pix_fmt', 'yuv420p', '-c:a', 'aac', '-b:a', '128k', '-shortest', '-movflags', '+faststart', out], check=True)
    subprocess.run(['node', js, wd, 'thumb'], check=True)
    shutil.rmtree(fr, ignore_errors=True)
    return T


def upload(d, mp4, thumb):
    size = os.path.getsize(mp4)
    s = api('POST', '/yt-start', {'id': d['id'], 'bytes': size})
    if 'upload_url' not in s:
        raise RuntimeError('Không mở được phiên tải lên: ' + json.dumps(s, ensure_ascii=False)[:300])
    r = curl(['-X', 'PUT', '-H', 'Content-Type: video/mp4', '--data-binary', '@' + mp4, s['upload_url']], timeout=900)
    vid = json.loads(r).get('id')
    if not vid:
        raise RuntimeError('YouTube không trả mã video: ' + r[:300].decode(errors='replace'))
    return api('POST', '/yt-done', {'id': d['id'], 'video_id': vid}, {'thumb': thumb})


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--list', action='store_true')
    ap.add_argument('--id', type=int)
    ap.add_argument('--auto', action='store_true', help='làm các tin còn lượt hôm nay')
    ap.add_argument('--upload', action='store_true')
    ap.add_argument('--out', default=os.path.join(os.getcwd(), 'video-out'))
    a = ap.parse_args()
    q = api('GET', '/yt-queue?n=6')
    if a.list:
        print('Kết nối:', q['connected'], '· còn lượt hôm nay:', q['left_today'])
        for x in q['items']:
            print(x['id'], len(x['images']), 'ảnh', '· tọa độ' if x.get('lat') else '', '·', len(x.get('nearby') or []), 'tiện ích ·', x['title'][:70])
        return
    items = [x for x in q['items'] if not a.id or x['id'] == a.id]
    if a.id and not items:
        sys.exit(f'Tin {a.id} không có trong danh sách chờ (chưa đồng ý dùng ảnh, ít ảnh, đã có video hoặc đang ẩn).')
    if a.auto:
        items = items[:q['left_today']] if a.upload else items[:1]
    else:
        items = items[:1]
    if a.upload and not q['connected']:
        sys.exit('Chưa kết nối kênh YouTube trong Điều hành → YouTube.')
    res = []
    for d in items:
        wd = os.path.join(a.out, str(d['id']))
        print('▶ Tin', d['id'], d['title'][:60])
        build(d, wd)
        mp4 = os.path.join(a.out, f"video-{d['id']}.mp4")
        T = render(wd, mp4)
        print(f'  ✓ {mp4} ({T:.0f}s, {os.path.getsize(mp4) / 1e6:.1f} MB)')
        r = {'id': d['id'], 'file': mp4, 'secs': round(T)}
        if a.upload:
            u = upload(d, mp4, os.path.join(wd, 'thumb.jpg'))
            print('  ✓ Đã đăng:', json.dumps(u, ensure_ascii=False))
            r['youtube'] = u
            shutil.rmtree(wd, ignore_errors=True)
        res.append(r)
    print(json.dumps(res, ensure_ascii=False))


if __name__ == '__main__':
    main()
