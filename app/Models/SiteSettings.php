<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\{Database,ImageUpload};
use PDO;

/** One allowlisted key per row, grouped by administrator-facing sections. */
final class SiteSettings {
    public const TABS=['marca'=>'Identidade visual','contato'=>'Contatos e WhatsApp','redes'=>'Redes sociais','textos'=>'Textos institucionais','seo'=>'SEO e compartilhamento'];
    public const IMAGE_KEYS=['logo','favicon','about_image','seo_image'];
    private static ?array $cache=null;
    public static function definitions(): array {
        // label, type, max characters, initial value, required, hint
        return [
            'marca'=>[
                'Identidade da empresa'=>[
                    'brand_name'=>['Nome da marca','text',70,'PrimeMarke',true,'Exibido no cabeçalho, rodapé e painel.'],
                    'logo'=>['Logomarca','image',2048,'',false,'Prefira PNG ou WebP com fundo transparente. Sem imagem, usamos o ícone e o nome da marca.'],
                    'favicon'=>['Ícone da aba (favicon)','image',2048,'',false,'Uma imagem quadrada. Sem seleção, a logomarca será usada, quando disponível.'],
                ],
            ],
            'contato'=>[
                'Canais públicos'=>[
                    'contact_email'=>['E-mail público','email',254,'contato@primemarke.com.br',false,'Confira se é o endereço real de atendimento.'],
                    'contact_phone'=>['Telefone de atendimento','tel',35,'',false,'Ex.: (81) 90000-0000. Para chamada internacional, informe o DDI.'],
                    'whatsapp_number'=>['WhatsApp com DDI e DDD','whatsapp',30,'',false,'Ex.: 5581900000000 (somente um número, sem extensão). Deixe vazio para ocultar o link.'],
                    'whatsapp_message'=>['Mensagem inicial do WhatsApp','textarea',500,'Olá! Gostaria de solicitar um orçamento.',false,'Texto preenchido quando o visitante abre a conversa.'],
                    'contact_location'=>['Localização / endereço','text',160,'São Paulo, SP - Brasil',false,'Informação pública. Ajuste para a localização real da empresa.'],
                    'contact_hours'=>['Horário de atendimento','text',160,'',false,'Opcional. Ex.: Segunda a sexta, 8h às 18h.'],
                ],
                'Formulário de orçamento'=>[
                    'contact_form_email'=>['E-mail que recebe as solicitações','email',254,'',false,'Privado no painel. Recebe aviso de novo lead. O formulário salva no MySQL mesmo sem e-mail. Se vazio, usa config/mail.php / PM_CONTACT_TO. O remetente PM_CONTACT_FROM permanece no servidor.'],
                ],
            ],
            'redes'=>[
                'Perfis oficiais'=>[
                    'instagram_url'=>['Instagram','url',2048,'',false,'Link completo do perfil.'],
                    'facebook_url'=>['Facebook','url',2048,'',false,'Link completo da página.'],
                    'linkedin_url'=>['LinkedIn','url',2048,'',false,'Link completo da empresa.'],
                    'youtube_url'=>['YouTube','url',2048,'',false,'Link completo do canal.'],
                    'tiktok_url'=>['TikTok','url',2048,'',false,'Link completo do perfil.'],
                    'github_url'=>['GitHub','url',2048,'',false,'Link completo do perfil ou organização.'],
                ],
            ],
            'textos'=>[
                'Página inicial · apresentação'=>[
                    'hero_badge'=>['Texto acima do título','text',160,'Soluções digitais que elevam sua marca',true,''],
                    'hero_title'=>['Título principal (parte fixa)','text',160,'Transformamos sua presença digital em',true,''],
                    'hero_phrases_pt'=>['Frases animadas (português)','textarea',400,"resultados reais.\nexperiências memoráveis.\nvendas diárias.\nsucesso online.",true,'Uma frase por linha, até 8 frases de 80 caracteres.'],
                    'hero_phrases_en'=>['Frases animadas (inglês)','textarea',400,"real results.\nmemorable experiences.\ndaily sales.\nonline success.",false,'Opcional: sem inglês, as frases em português serão utilizadas.'],
                    'hero_description'=>['Texto de apresentação','textarea',600,'Criamos sites profissionais, landing pages, lojas virtuais e soluções digitais que fazem sua empresa crescer.',true,''],
                ],
                'Sobre a empresa'=>[
                    'about_title'=>['Título (primeira parte)','text',160,'Somos especialistas em transformar ideias em',true,''],
                    'about_highlight'=>['Destaque do título','text',120,'presença digital.',false,''],
                    'about_description'=>['Texto institucional','textarea',2000,'Com experiência, criatividade e estratégia, entregamos performance e atendimento personalizado. Mais que um site, criamos experiências digitais memoráveis voltadas para a conversão.',true,''],
                    'about_image'=>['Imagem institucional','image',2048,'public/assets/img/computadorPrime.png',false,'Selecione uma imagem na biblioteca ou envie outra.'],
                    'about_features'=>['Diferenciais','textarea',600,"Projetos personalizados\nTecnologia moderna\nSEO Avançado\nAlta velocidade\n100% Responsivo\nSuporte Dedicado",false,'Uma vantagem por linha (até 8, com até 80 caracteres cada).'],
                ],
                'Serviços'=>[
                    'services_badge'=>['Texto de seção','text',100,'Nossas Soluções',false,''],
                    'services_title'=>['Título da seção','text',160,'Sua presença digital começa aqui',true,''],
                    'service_1_title'=>['Serviço 1 · título','text',100,'Desenvolvimento de Sites',true,''],
                    'service_1_description'=>['Serviço 1 · descrição','textarea',500,'Sites institucionais modernos, rápidos e focados em apresentar sua marca com excelência.',true,''],
                    'service_2_title'=>['Serviço 2 · título','text',100,'Landing Pages',true,''],
                    'service_2_description'=>['Serviço 2 · descrição','textarea',500,'Páginas de alta performance e copywriting persuasivo, 100% focadas em conversão.',true,''],
                    'service_3_title'=>['Serviço 3 · título','text',100,'Lojas Virtuais',true,''],
                    'service_3_description'=>['Serviço 3 · descrição','textarea',500,'E-commerce completo, seguro e otimizado para vender seus produtos online 24/7.',true,''],
                    'service_4_title'=>['Serviço 4 · título','text',100,'Catálogo Digital',true,''],
                    'service_4_description'=>['Serviço 4 · descrição','textarea',500,'Catálogos online modernos integrados diretamente com o WhatsApp da sua empresa.',true,''],
                    'service_5_title'=>['Serviço 5 · título','text',100,'Página de Links',true,''],
                    'service_5_description'=>['Serviço 5 · descrição','textarea',500,'Reúna WhatsApp, Instagram, catálogo, portfólio e outros links em uma página profissional para colocar na bio do Instagram.',true,''],
                    'service_6_title'=>['Serviço 6 · título','text',100,'Manutenção e Suporte',true,''],
                    'service_6_description'=>['Serviço 6 · descrição','textarea',500,'Atualizações de segurança, correções.',true,''],
                ],
                'Portfólio e Blog'=>[
                    'portfolio_badge'=>['Texto de seção do portfólio','text',100,'Nosso Portfólio',false,''],
                    'portfolio_title'=>['Título do portfólio','text',160,'Projetos que geram resultados',true,''],
                    'portfolio_description'=>['Introdução do portfólio','textarea',600,'Explore nossos trabalhos mais recentes. Desenvolvemos interfaces focadas na experiência do usuário e alta conversão.',true,''],
                    'home_blog_title'=>['Título do Blog na Home','text',160,'Conteúdo para transformar',true,''],
                    'home_blog_highlight'=>['Destaque do título do Blog','text',120,'ideias em resultados',false,''],
                    'home_blog_description'=>['Introdução do Blog na Home','textarea',600,'Conteúdos sobre tecnologia, desenvolvimento web, marketing digital, inteligência artificial e estratégias para fortalecer a presença digital da sua empresa.',true,''],
                    'blog_title'=>['Título da página Blog','text',160,'Ideias, estratégias e tecnologia para',true,''],
                    'blog_highlight'=>['Destaque do título da página Blog','text',120,'fazer sua empresa crescer',false,''],
                    'blog_description'=>['Introdução da página Blog','textarea',800,'Conteúdos sobre desenvolvimento web, marketing digital, tecnologia, inteligência artificial e negócios para ajudar empresas a crescer no ambiente digital.',true,''],
                ],
                'Chamadas para ação e rodapé'=>[
                    'home_blog_cta_badge'=>['Chamada do Blog na Home · texto superior','text',160,'Quer colocar sua empresa no digital?',false,''],
                    'home_blog_cta_title'=>['Chamada do Blog na Home · título','text',180,'Transforme conhecimento em resultados para o seu negócio.',true,''],
                    'home_blog_cta_description'=>['Chamada do Blog na Home · descrição','textarea',700,'A PrimeMarke desenvolve sites, landing pages, lojas virtuais, catálogos e soluções digitais para fortalecer sua presença online.',true,''],
                    'blog_cta_title'=>['Chamada da página Blog · título','text',180,'Sua empresa está preparada para crescer no digital?',true,''],
                    'blog_cta_description'=>['Chamada da página Blog · descrição','textarea',700,'Criamos sites, landing pages, lojas virtuais, catálogos digitais e soluções personalizadas para transformar sua presença online.',true,''],
                    'article_cta_title'=>['Chamada de artigos · título','text',180,'Sua empresa também pode ter uma presença digital profissional',true,''],
                    'article_cta_description'=>['Chamada de artigos · descrição','textarea',700,'Desenvolvemos sites, landing pages, lojas virtuais, catálogos digitais e páginas de links pensadas para fortalecer sua marca.',true,''],
                    'article_sidebar_title'=>['Chamada lateral de artigo · título','text',160,'Precisa de um site profissional?',true,''],
                    'article_sidebar_description'=>['Chamada lateral de artigo · descrição','textarea',500,'Criamos soluções digitais modernas, responsivas e focadas em resultados.',true,''],
                    'contact_title'=>['Título da seção Contato','text',180,'Vamos criar um projeto incrível para sua empresa?',true,''],
                    'contact_description'=>['Texto da seção Contato','textarea',700,'Sua empresa merece um site que realmente vende. Entre em contato agora e leve seu projeto ao próximo nível.',true,''],
                    'footer_description'=>['Descrição do rodapé','textarea',600,'Soluções digitais que elevam sua marca. Transformando ideias em resultados reais.',true,''],
                ],
            ],
            'seo'=>[
                'Endereço e indexação'=>[
                    'site_url'=>['URL pública do site','site_url',2048,'',false,'Ex.: https://primemarke.com. Opcional; informe o endereço real para emitir URLs canônicas e imagens sociais absolutas.'],
                    'robots_index'=>['Permitir indexação por buscadores','checkbox',1,'1',false,'Se desmarcado, as páginas públicas emitem noindex, follow; isso não bloqueia o acesso.'],
                ],
                'Página inicial'=>[
                    'seo_home_title'=>['Título SEO da Home','text',160,'PrimeMarke | Soluções digitais que elevam sua marca',false,'Se vazio, usamos o nome da marca.'],
                    'seo_home_description'=>['Descrição SEO da Home','textarea',320,'Transformamos ideias em resultados reais. Criamos sites profissionais, landing pages e lojas virtuais para sua empresa crescer.',true,'Recomendação: cerca de 150–160 caracteres.'],
                    'seo_og_title'=>['Título para compartilhamento da Home','text',160,'PrimeMarke - Agência Digital',false,'Se vazio, usamos o título SEO da Home.'],
                    'seo_og_description'=>['Descrição para compartilhamento da Home','textarea',320,'Soluções digitais que elevam sua marca. Fale conosco e leve seu projeto ao próximo nível.',false,'Se vazio, usamos a descrição SEO.'],
                ],
                'Blog e imagem de compartilhamento'=>[
                    'seo_blog_title'=>['Título SEO do Blog','text',160,'',false,'Se vazio, usamos Blog | Nome da marca. Os artigos sempre usam o próprio título.'],
                    'seo_blog_description'=>['Descrição SEO do Blog','textarea',320,'Conteúdos sobre tecnologia, marketing digital, desenvolvimento web, inteligência artificial e negócios.',true,'Os artigos utilizam seus próprios resumos.'],
                    'seo_image'=>['Imagem padrão de compartilhamento','image',2048,'',false,'Preferencialmente 1200 × 630. Nos artigos, a capa tem prioridade.'],
                ],
            ],
        ];
    }
    public static function fields(string $tab): array {
        if (!isset(self::TABS[$tab])) throw new \InvalidArgumentException('Seção inválida.');
        $fields=[];foreach(self::definitions()[$tab] as $section) $fields+=$section;
        return $fields;
    }
    public static function defaults(): array {
        $out=[];foreach(self::TABS as $tab=>$label) foreach(self::fields($tab) as $key=>$def) $out[$key]=$def[3];
        return $out;
    }
    public static function all(): array {
        if (self::$cache===null) {
            $stored=Database::pdo()->query('SELECT setting_key,setting_value FROM site_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
            $default=self::defaults();
            self::$cache=array_replace($default,array_intersect_key($stored,$default));
        }
        return self::$cache;
    }
    public static function get(string $key): string {return (string)(self::all()[$key]??'');}
    public static function esc(string $value): string {return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
    public static function html(string $key): string {return self::esc(self::get($key));}
    public static function lines(string $value): array {
        return array_values(array_filter(array_map('trim',preg_split('/\R/u',$value)?:[]),static fn($v)=>$v!==''));
    }
    public static function image(string $key): string {return ImageUpload::url(self::get($key));}
    public static function whatsappUrl(): string {
        $number=self::get('whatsapp_number');
        if($number==='') return '';
        $message=self::get('whatsapp_message');
        return 'https://wa.me/'.$number.($message!==''?'?text='.rawurlencode($message):'');
    }
    /** Fallback points to the working contact form/section, rather than a dummy href. */
    public static function contactUrl(string $fallback):string {return self::whatsappUrl()?:$fallback;}
    public static function phoneUrl():string {
        $phone=self::get('contact_phone');
        return $phone!==''?'tel:'.(str_starts_with($phone,'+')?'+':'').preg_replace('/\D/','',$phone):'';
    }
    public static function emailUrl(): string {
        return self::get('contact_email')!==''?'mailto:'.str_replace('%40','@',rawurlencode(self::get('contact_email'))):'';
    }
    public static function socials(): array {
        $out=[];
        foreach(['instagram_url'=>['Instagram','fa-brands fa-instagram'],'facebook_url'=>['Facebook','fa-brands fa-facebook-f'],'linkedin_url'=>['LinkedIn','fa-brands fa-linkedin-in'],'youtube_url'=>['YouTube','fa-brands fa-youtube'],'tiktok_url'=>['TikTok','fa-brands fa-tiktok'],'github_url'=>['GitHub','fa-brands fa-github']] as $key=>[$label,$icon]) {
            $url=self::get($key);if($url!=='')$out[]=[$label,$icon,$url];
        }
        if(self::whatsappUrl()!=='')$out[]=['WhatsApp','fa-brands fa-whatsapp',self::whatsappUrl()];
        if(self::get('contact_email')!=='')$out[]=['E-mail','fa-solid fa-envelope',self::emailUrl()];
        return $out;
    }
    public static function canonical(string $route=''): string {
        $base=self::get('site_url');return $base===''?'':rtrim($base,'/').'/'.ltrim($route,'/');
    }
    public static function absoluteImage(string $path): string {
        if($path==='') return '';
        if (preg_match('~^https?://~i',$path))return $path;
        if(str_starts_with($path,'public/assets/'))return self::canonical($path);
        return '';
    }
    private static function validate(string $key,string $value,array $def): string {
        [$label,$type,$max,,$required]=$def;
        $value=trim($value);
        if(!mb_check_encoding($value,'UTF-8')||mb_strlen($value)>$max||str_contains($value,"\0")||($required&&$value===''))
            throw new \InvalidArgumentException($label.': confira o preenchimento e o limite de '.$max.' caracteres.');
        if($type!=='textarea' && preg_match('/[\x00-\x1f\x7f]/',$value))throw new \InvalidArgumentException($label.': caracteres de controle não permitidos.');
        if($type==='checkbox') return $value==='1'?'1':'0';
        if($value==='')return '';
        if($type==='email' && (!filter_var($value,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$value)))throw new \InvalidArgumentException($label.': informe um e-mail válido.');
        if(in_array($type,['url','site_url'],true)){
            $value=ImageUpload::validateUrl($value,false);
            $parts=parse_url($value);
            if(!$parts||isset($parts['user'])||isset($parts['pass']))throw new \InvalidArgumentException($label.': informe um link válido sem credenciais.');
            if($type==='site_url'){
                if(isset($parts['query'])||isset($parts['fragment']))throw new \InvalidArgumentException('URL pública: informe somente a base do site, sem parâmetros ou fragmentos.');
                $value=rtrim($value,'/');
            }
        }
        if($type==='whatsapp'||$type==='tel'){
            if(!preg_match('/^\+?[0-9() .\-]+$/D',$value))throw new \InvalidArgumentException($label.': informe apenas um número válido.');
            $digits=preg_replace('/\D/','',$value);
            if(!preg_match('/^[1-9][0-9]{7,14}$/D',$digits))throw new \InvalidArgumentException($label.': informe um número de 8 a 15 dígitos, com DDI no WhatsApp.');
            if($type==='whatsapp')$value=$digits;
        }
        if($type==='image'){
            $value=ImageUpload::validateUrl($value);
            if(preg_match('~^https?://~i',$value)){
                $parts=parse_url($value);
                if(!$parts||isset($parts['user'])||isset($parts['pass']))throw new \InvalidArgumentException($label.': informe um link de imagem sem credenciais.');
            }
        }
        if(in_array($key,['hero_phrases_pt','hero_phrases_en','about_features'],true)){
            $lines=self::lines($value);
            if(count($lines)>8||($required&&!$lines))throw new \InvalidArgumentException($label.': informe até 8 linhas.');
            foreach($lines as $line)if(mb_strlen($line)>80)throw new \InvalidArgumentException($label.': cada linha deve ter até 80 caracteres.');
            $value=implode("\n",$lines);
        }
        return $value;
    }
    /** Save one tab atomically, with media references protected by the CMS write lock. */
    public function save(string $tab,array $input,array $selectedMedia): void {
        $fields=self::fields($tab);$values=[];
        foreach($fields as $key=>$def) {
            if($def[1]==='image'&&!array_key_exists($key,$input))continue;
            if(!isset($input[$key])||!is_string($input[$key]))throw new \InvalidArgumentException('Campo ausente ou inválido: '.$def[0].'.');
            $values[$key]=self::validate($key,$input[$key],$def);
        }
        Database::write(static function(PDO $db)use($values,$fields,$selectedMedia):void{
            $select=$db->prepare('SELECT setting_value FROM site_settings WHERE setting_key=?');
            $save=$db->prepare('INSERT INTO site_settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            foreach($values as $key=>$value){
                if($fields[$key][1]==='image'){
                    $select->execute([$key]);$previous=(string)$select->fetchColumn();
                    Media::attach($db,$value,(int)($selectedMedia[$key]??0),$fields[$key][0],$previous);
                }
                $save->execute([$key,$value]);
            }
        });
        self::$cache=null;
    }
}
