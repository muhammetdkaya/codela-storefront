# Codela Storefront — ajan çalışma kuralları

Bu dosya bu depoda çalışan tüm ajanlar (Codex, Claude ve diğerleri) içindir. Yalnız güncel ve kalıcı kuralları içerir. Tarihli sürüm, doğrulama ve yayın kayıtları [docs/history/durum-kaydi.md](docs/history/durum-kaydi.md) dosyasındadır; 17 Aralık 2026 öncesindeki AGENTS.md içeriği de orada değiştirilmeden saklanır. Kullanıcının güncel talimatı her zaman önceliklidir.

## Başlarken

1. Bu dosyayı oku. 2.1 işlerinde önce `muhammetdkaya/codela` deposundaki `docs/2.1/README.md`, `docs/2.1/gorevler.md` ve `docs/2.1/calisma-modeli.md` okunur; görev kimliği olmayan 2.1 işi başlatılmaz.
2. [Ortak tasarım sözleşmesi](docs/design-system.md), [teknik durum ve geçmiş](docs/storefront-theme.md), [mimari rapor](docs/architecture-review-2026-10-12.md) ve [uygulama rehberi](docs/architecture-remediation-guide-2026-10-12.md). Mimari belgeler tarihli bulgulardır; güncel kaynakta yeniden doğrula.
3. Güncel main'i, açık PR'ları ve ilgili testleri incele. Tamamlanmış işi yeniden yapma. Yerel ve eşzamanlı değişiklikleri koru; eski SHA'yı zorla main'e taşıma.
4. Kullanıcıdan burada kayıtlı tercihleri yeniden anlatmasını isteme.

## Depo, ortamlar ve yayın sınırları

- Güncel tema kaynağı bu depoda: `theme/codela-storefront/`. Sürüm `style.css` içindedir.
- Eklenti ayarları, REST köprüsü ve tema yükleyici `muhammetdkaya/codela` deposunda kalır. Temanın ihtiyaç duyduğu ayarları ilgili eklenti alt menüsüne aynı geliştirme kapsamında orada ekle; eklenti ayar değişikliklerini ara ara toplu yayınla.
- Eklenti paketindeki 0.1.1 tema kopyası yalnız dondurulmuş ilk kurulum yedeğidir; tema değişikliklerini oraya yazma.
- `muhammetdkaya/codela-site` tanıtım temasını değiştirme.
- Depo GitHub kullanım limitleri nedeniyle bilinçli olarak herkese açıktır (17 Aralık 2026 kararı). Şifreleri, sırları, kişisel veriyi veya müşteri verisini kodda, belgede veya günlükte tutma; FTP bilgileri yalnız GitHub Secrets'tadır.
- codela.dev test ortamı olarak kullanılır; geliştirme sırasında bozulması kabul edilebilir. `theme/**` değişiklikleri main'e girince `deploy.yml` ile codela.dev'e otomatik dağıtılır.
- Müşteri sitelerine giden kararlı güncelleme kanalı (GitHub Release ve `stable` dalındaki manifest) yalnız `.releases/storefront.json` dosyasındaki açık taleple ilerler. Bu dosyayı yalnız kullanıcının açık talebiyle değiştir.
- codela.dev dağıtımı, GitHub Release, kararlı besleme, müşteri sitesine kurulum, temanın etkinleşmesi ve WordPress.org yayını ayrı durumlardır; birini diğerinin yerine sayma.

## Değişiklik akışı

- Her iş ayrı dalda yapılır: `claude/<konu>`, `codex/<konu>` gibi. Bir iş tek ajana atanır; aynı dosyaları eşzamanlı değiştiren iki iş açma.
- Muhammet'in 17 Aralık 2026 kararı: ajanlar işlerini Muhammet'in onayına getirmez. İş dalda yapılır; testler geçince sahip ajan main'e kendisi birleştirir. main'e giren değişiklik codela.dev'e gider; codela.dev test ortamıdır, bozulursa ileri düzeltilir. Muhammet'in açık onayı yalnız müşteri kanalları (`.releases/`, `/codela-publish`, kararlı tema beslemesi, WordPress.org), gerçek para ve müşteri verisi, ticari ve hukuki kararlar ve toplu silme için gerekir. Ayrıntı: `muhammetdkaya/codela` deposundaki `docs/2.1/calisma-modeli.md`. Mevcut çalışma zamanı CSS dosyalarındaki saf CSS değişiklikleri için [docs/deferred-qa-policy.md](docs/deferred-qa-policy.md) içindeki hızlı yol geçerlidir.
- Bir ajanın işini diğer ajan inceler. Para, ödeme, kişisel veri ve yetki kodunda inceleme birleşmeden önce yapılır; diğer işlerde birleşmeden sonra da olabilir ve bulgu yeni bir düzeltmeyle çözülür.
- Yetkili yayın zinciri: kullanıcı geliştirmeyi ve yayını yetkilendirdiğinde yeni sürüm normal, güncel main tabanlı PR'a kaydedilir. PR'ın tam head SHA'sı, mevcut main SHA'sı ve artırılan sürüm doğrulanır; depo sahibi hesabıyla PR'a tek satır `/codela-publish HEAD_SHA BASE_SHA VERSION` yazılır. Kod incelemesi, taslak ve eski PR'lar yayınlanmaz. Başarısız kontrolde gerçek neden düzeltilir ve yeni head/base için yetki satırı güncellenir; ana dal değişmişse güvenli rebase ve yeni test gerekir. Ayrıntı: [docs/releases/automatic-release.md](docs/releases/automatic-release.md).
- CI/yayın güvenlik altyapısı değişiklikleri yetkili yayın zinciriyle otomatik yayınlanmaz; ajan, ilgili sözleşme testlerini çalıştırdıktan sonra elle birleştirir. WordPress.org yayın yetkisi ayrıdır.
- CI hatasında `Codela CI failure feedback` tarafından açılan `[Codela CI]` Issue kaydını ve Actions loglarını incele. Test veya güvenlik kontrollerini atlama. FTP/release hatasında mevcut dağıtım ve checksum durumunu doğrulamadan tekrar yayınlama. Aynı run için ayrı Issue açma.
- Ertelenmiş toplu QA: saf CSS canlı yayınlarında uygulama testi beklenmez; PHP/JS/güvenlik ve altyapı testleri korunur. Canlı dağıtıma `[skip ci]` ekleme.
- Playwright CI hazırlığında `scripts/ci-playwright.py` kullan: kilitli motorları önbellekten kullan, gerçek launch probe başarılıysa apt çalıştırma; Ubuntu runner'da gerekirse resmî imzalı Ubuntu arşiv ve güvenlik kaynaklarıyla sınırlı geçici apt yapılandırması kullan. Browser smoke testlerini veya apt imza denetimini atlama.
- Özel Codela depo sürüm sorgusundaki HTTP 404 için yetkiyi genişletme veya depoyu açma. Storefront'ta mevcut stable kaynak/digest eşleşmesi yalnız daha önce yayınlanmış eklenti minimumunu karşılar; yükseltilmiş minimum için read-only `CODELA_DEPENDENCY_READ_TOKEN` veya bağımsız doğrulanmış manuel yayın gerekir. Not: `codela` deposu 17 Aralık 2026 itibarıyla herkese açık; bu kuralın hâlâ gerekli olup olmadığı 2.1 görevi P1-1 kapsamında doğrulanacak.

## Sürüm ve kayıt kuralları

- Gerçek sürüm yükseltmesinde `style.css` içindeki `Version` ve sürüme bağlı paket testi beklentileri birlikte güncellenir. Tema ile eklenti sürümleri ayrı belirtilir.
- Yalnız belge değişikliği için ürün sürümünü artırma veya yayın başlatma. Kayıtlar yeni bir yayın yetkisi vermez.
- Her anlamlı çalışma veya sürüm sonunda [docs/history/durum-kaydi.md](docs/history/durum-kaydi.md) dosyasının en üstüne kısa kayıt ekle: tarih; bileşen ve eski → yeni sürüm (tema ve eklenti ayrı); biten işler; yapılan ve yapılmayan doğrulamalar; yayın durumu ve kanıtı (commit, Actions koşusu); kalanlar; sıradaki iş ve tamamlanma ölçütü.
- Yalnız doğrulanmış bilgiyi yaz. "Yapıldı", "test edildi", "codela.dev'e dağıtıldı" ve "yayımlandı" ayrı durumlardır; bekleyen veya başarısız yayını başarılı gösterme. SHA veya dağıtım sonucu sonradan belli olursa ayrı bir belge commit'iyle tamamla. Çalışma yarıda kalırsa mevcut aşamayı ve devam adımını kaydet.
- AGENTS.md'ye tarihli durum kaydı ekleme; yalnız kalıcı kural değişince güncelle. Kalıcı ürün kararı değişirse aşağıdaki bölümü güncelle.

## Roller

- Muhammet (depo sahibi): ürün kararları, yayın onayı ve gerçek müşteri sınırları.
- Claude ve Codex: görevleri uygular, testleri geçen kendi işlerini main'e birleştirir ve birbirinin işini inceler. Ayrıntılı iş bölümü `muhammetdkaya/codela` deposundaki `docs/2.1/calisma-modeli.md` dosyasındadır.
- Dot (Codex): bakım, hata ve teknik takip; CI, codela.dev dağıtımları ve açık PR'ları izler, sırası gelen Codex görevini başlatır. Kod yazmaz, PR birleştirmez.
- Duet (Claude): Muhammet'in bekleyen karar ve onaylarını izler, sırası gelen Claude görevini başlatır. Kod yazmaz, PR birleştirmez.

## Sahiplik ve ortak tasarım

- Tek Interactivity store, tek native dialog, tek dock. `assets/storefront.js` bileşim noktası; search/cart/overlay/dock ayrı controller'lardır. Yeni controller/SPA/router veya ikinci sepet motoru kurmayın.
- Tüm tema düğmeleri `inc/ui.php`, `assets/styles/tokens.css`, `assets/styles/components.css` içindeki Button/IconButton/pressable sözleşmesini kullanır. Sayfa CSS'i yerleşim ve mevcut token override'larını sağlar; yeni kopya paint/pressed/focus kuralları eklemeyin.
- Tema mevcut appearance `account=theme` sözleşmesiyle native Woo girişli hesap sunumunu da yönetir. Bağımsız Codela modülleri endpoint/hook sahibi kalır; başka temaların `.codela-my-account-layout` kapsamına ortak tema form/card/nav stilleri taşımayın.
- Kaynak isimleri platform/cihaz adlarından bağımsızdır. Standart semantik HTML, reduced-motion, 44px hedefler ve erişilebilir isimler korunur.
- **Ortak UI kapsamı:** 0.1.52 Button/IconButton büyüme, esnek bırakma ve saydam yüzey kuralları tokens/components içinde uygulanmıştır. Güncel HEAD kontrolü yapın; F5 için bu stilleri geri almayın veya sayfa CSS'ine kopyalamayın. Yayın kanıtı [durum kaydı arşivindedir](docs/history/durum-kaydi.md).

## Tema için kalıcı ürün kararları

- Öncelik sırası: **hız → sağlam altyapı → kullanım kolaylığı → görsel tasarım**. Renkler ve görünüm değişebilir; altyapı bu önceliklere göre kurulmalı.
- Mobil uygulama hissi; hızlı tepki, tutarlı gezinme ve düzgün geçişler demektir. Bu his için gereksiz kod, ağır bağımlılık veya SPA/headless mimarisi ekleme.
- Modern WordPress blok tema, theme.json ve Interactivity API kullanılır. Sepet işlemlerinde WooCommerce Store API esas alınır; para, stok ve miktar hesabının kaynağı sunucudur.
- **Tema Codela eklentisine bağımlıdır; eklenti temadan bağımsız çalışır.**
- Tema ayarları mevcut Codela ayar sayfasında yönetilir. Ortak görünüm ayarları yeniden oluşturulmaz.
- Tema paneli tek sayfadır: kurulum/güncelleme, kompakt Header/Ürün/Footer ayarları, Google entegrasyonu ve demo birlikte sunulur; ayrı tema alt sayfaları ve WordPress bağlantı kartı yoktur. Vurgu rengi Genel → Vitrin Tasarımı alanından gelir; Storefront fontu temadan miras, köşeleri sabit 12px'tir. Diğer temalardaki eklenti tasarım seçenekleri korunur. Sayfa içerikleri native sayfa alt panelindedir.
- Küçük değişikliklerde de mevcut codela.dev otomatik dağıtımı açık kalır. Bağlantılı değişiklikleri topluca yap, yalnız ilgili dosyaları incele ve dağıtım sonuçlarını gereksiz tekrarlarla sorgulama. WordPress.org yayını ayrı yetki gerektirir.
- Tasarım sade ve ürün odaklıdır. Kullanıcının aradığı özgünlük, karmaşık veya bilim kurgu dekorları eklemek anlamına gelmez. Sayfaları kullanım amacı ve örneklerle değerlendirerek tek tek geliştir.
- Header: mobilde logo solda, Menü en sağda sabit konumdadır. Alt menü varsayılan açık, Header ayarından kapatılabilir. Üründe satın alma alanı dock yerini aldığında sepet menünün hemen solunda görünür; arama ve hesap menüden erişilir. Satın alma formu olmayan, fiyatsız veya stoksuz ürün dahil tüm ürün sayfalarında normal dock gizlidir. Alt menü kapalıysa mevcut araçlar üstte kalır; masaüstü menü/orta marka/sağ araçlar düzeni korunur.
- Mobilde menü/arama ve ürün dışındaki sepet tam ekran kalır; ürün sayfasında aynı sepet dialog'u dock olmadan kompakt açılır. Kullanıcının 20 Ekim 2026 talebiyle 901px+ arama header içinde yatay formdur, sepet açılış/kapanış animasyonlu sağ paneldir. Menü mevcut native dialog/popovertarget akışını korur.
- Tek overlay controller menü/arama/sepet görünümünü yönetir. Mobilde aynı native dialog ve sabit geometri korunur; 901px+ arama aynı düğümleri header slot'una taşır, sepet aynı dialog'un sağ panel yerleşimidir. Mobil dialog transform edilmez; desktop drawer giriş/çıkışı animasyonludur. Mevcut aynı DOM düğmesinin Menu/X dönüşümü, reduced-motion, klavye/odak ve kaydırma konumu korunur.
- Arama hızlı ve doğru olmalı; gecikmiş eski sonuç yeni sorguyu ezmemeli. Mevcut sürümün yazım hatası toleransı olmayan aramasını gelişmiş arama gibi tanıtma.
- Tutarlı ikon dili: Framework7 Icons özgün SVG çizimleri/viewBox değerleri, 24px ortak CSS/HTML kutusu ve tek renk. İki çizgili Menu/X geçişi mevcut istisnadır; dolgu tabanlı SVG'lere zorla stroke veya 24×24 viewBox uygulanmaz. Temada yalnız kullanılan yerel SVG dosyaları yüklenir; tüm paketi, ikon fontunu, CDN veya ikon JavaScript çalışma zamanını ekleme. Eklentinin mevcut SVG maskeleri korunur; yeni/değişen ikonlar bu standarda kademeli geçirilir. Yönetim ikon CSS dosyasını mağazaya yükleme.
- Ana sayfa, hakkımızda ve iletişim içerikleri kullanıcı tarafından rahatça düzenlenebilmelidir. İçerik düzenleme deneyimi henüz kesinleşmedi; mevcut WordPress metin/blok alanının tek başına kullanıcı ihtiyacını çözdüğünü varsayma. Elementor veya başka ağır bir sayfa oluşturucuyu kendiliğinden ekleme.
- Ürün, mağaza, sepet ve ödeme sayfalarının standart tasarımını tema yönetir; bunlar için kullanıcıya sayfa oluşturucu düzenleme zorunluluğu getirme.
