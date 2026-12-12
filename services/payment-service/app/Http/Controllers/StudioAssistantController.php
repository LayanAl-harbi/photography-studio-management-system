<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class StudioAssistantController extends Controller
{
    public function ask(Request $request): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:600'],
            'locale' => ['sometimes', 'string', 'in:en,ar'],
        ]);
        $locale = $data['locale'] ?? (app()->isLocale('ar') ? 'ar' : 'en');
        $studio = $this->loadStudioData();
        $context = $this->studioContext($studio);
        $answer = $this->askAiProvider($data['question'], $locale, $context);

        return response()->json([
            'answer' => $answer ?? $this->answerLocally($data['question'], $locale, $studio),
            'source' => $answer === null ? 'local' : 'ai',
        ]);
    }

    private function loadStudioData(): array
    {
        $packages = [];
        $photographers = [];
        $bookingUrl = rtrim((string) config('services.booking_service.url'), '/');
        $authUrl = rtrim((string) config('services.auth_service.url'), '/');
        $profilesUrl = rtrim((string) config('services.profiles_service.url'), '/');

        if ($bookingUrl !== '') {
            try {
                $response = Http::acceptJson()->connectTimeout(2)->timeout(4)->get($bookingUrl.'/api/packages');
                if ($response->successful() && is_array($response->json('data'))) {
                    $packages = collect($response->json('data'))
                        ->filter(fn ($package) => is_array($package) && ! empty($package['name']) && is_numeric($package['price'] ?? null))
                        ->map(fn ($package) => [
                            'name' => (string) $package['name'],
                            'description' => trim((string) ($package['description'] ?? '')),
                            'price' => (float) $package['price'],
                        ])->values()->all();
                } else {
                    Log::notice('Studio assistant could not load active packages.', ['status' => $response->status()]);
                }
            } catch (ConnectionException $exception) {
                Log::notice('Studio assistant could not connect to Booking Service.', ['error' => $exception->getMessage()]);
            }
        }

        if ($authUrl !== '') {
            try {
                $response = Http::acceptJson()->connectTimeout(2)->timeout(4)->get($authUrl.'/api/photographers');
                if ($response->successful() && is_array($response->json('data'))) {
                    foreach ($response->json('data') as $photographer) {
                        if (! is_array($photographer) || empty($photographer['id']) || empty($photographer['name'])) {
                            continue;
                        }

                        $details = $photographer;
                        if ($profilesUrl !== '') {
                            try {
                                $profileResponse = Http::acceptJson()->connectTimeout(2)->timeout(3)
                                    ->get($profilesUrl.'/api/photographers/'.(int) $photographer['id'].'/profile');
                                if ($profileResponse->successful()) {
                                    $profile = $profileResponse->json();
                                    $profileDetails = is_array($profile) && is_array($profile['photographer'] ?? null)
                                        ? $profile['photographer']
                                        : [];
                                    $userDetails = is_array($profile) && is_array($profile['profile'] ?? null)
                                        ? $profile['profile']
                                        : [];
                                    $details = array_merge($photographer, $profileDetails, $userDetails);
                                }
                            } catch (ConnectionException $exception) {
                                Log::notice('Studio assistant could not load a photographer profile.', [
                                    'photographer_id' => (int) $photographer['id'],
                                    'error' => $exception->getMessage(),
                                ]);
                            }
                        }

                        $specialty = $details['specialty'] ?? $details['specialties'] ?? $details['bio'] ?? null;
                        if (is_array($specialty)) {
                            $specialty = implode(', ', array_filter($specialty, 'is_string'));
                        }
                        $photographers[] = [
                            'name' => (string) $photographer['name'],
                            'specialty' => is_string($specialty) ? trim($specialty) : '',
                        ];
                    }
                } else {
                    Log::notice('Studio assistant could not load active photographers.', ['status' => $response->status()]);
                }
            } catch (ConnectionException $exception) {
                Log::notice('Studio assistant could not connect to Authentication Service.', ['error' => $exception->getMessage()]);
            }
        }

        return ['packages' => $packages, 'photographers' => $photographers];
    }

    private function studioContext(array $studio): string
    {
        $packages = collect($studio['packages'])->map(function (array $package): string {
            $basePrice = $package['price'];

            return sprintf(
                '- %s: %s. Base 2-hour price: %s SAR; 4 hours: %s SAR; 6 hours: %s SAR.',
                $package['name'],
                $package['description'] !== '' ? $package['description'] : 'No description listed',
                number_format($basePrice, 2, '.', ''),
                number_format($basePrice * 1.5, 2, '.', ''),
                number_format($basePrice * 2, 2, '.', ''),
            );
        })->implode("\n");
        $photographers = collect($studio['photographers'])->map(fn (array $person): string => '- '
            .$person['name'].': '.($person['specialty'] !== '' ? $person['specialty'] : 'No specialty listed in the public profile.'))
            ->implode("\n");

        return "Studio hours: 08:00 AM–10:00 PM (Asia/Riyadh).\n"
            ."Pricing: the package price is for 2 hours; 4 hours costs 1.5x and 6 hours costs 2x.\n"
            ."Packages:\n".($packages !== '' ? $packages : '- Live package data is currently unavailable.')."\n"
            ."Photographers:\n".($photographers !== '' ? $photographers : '- Live photographer data is currently unavailable.')."\n"
            .'Booking: choose a package, choose a 2/4/6-hour duration, select an available time, review the cart, then pay by card or online. Use "Cancel & release slot" in the cart to cancel and release the time. The public website does not list a studio address or separate support contact.';
    }

    private function askAiProvider(string $question, string $locale, string $context): ?string
    {
        $openAiKey = (string) config('services.studio_assistant.openai_api_key');
        $geminiKey = (string) config('services.studio_assistant.gemini_api_key');
        $systemPrompt = 'You are Atelier Frame’s Mini Studio Assistant. Answer only from the provided studio context. Never invent package data, photographer specialties, address, or policies. If something is not listed, say so politely. Answer in '.($locale === 'ar' ? 'Arabic' : 'English').". Keep the answer concise.\n\nStudio context:\n".$context;

        if ($openAiKey !== '') {
            try {
                $response = Http::withToken($openAiKey)->acceptJson()->connectTimeout(3)->timeout(8)
                    ->post('https://api.openai.com/v1/chat/completions', [
                        'model' => (string) config('services.studio_assistant.openai_model', 'gpt-4o-mini'),
                        'temperature' => 0.2,
                        'max_tokens' => 350,
                        'messages' => [
                            ['role' => 'system', 'content' => $systemPrompt],
                            ['role' => 'user', 'content' => $question],
                        ],
                    ]);
                $answer = $response->json('choices.0.message.content');
                if ($response->successful() && is_string($answer) && trim($answer) !== '') {
                    return trim($answer);
                }
                Log::notice('Studio assistant AI provider returned an unusable response.', ['provider' => 'openai', 'status' => $response->status()]);
            } catch (ConnectionException $exception) {
                Log::notice('Studio assistant could not connect to its AI provider.', ['provider' => 'openai', 'error' => $exception->getMessage()]);
            }

            return null;
        }

        if ($geminiKey !== '') {
            try {
                $response = Http::withHeaders(['x-goog-api-key' => $geminiKey])->acceptJson()->connectTimeout(3)->timeout(8)
                    ->post('https://generativelanguage.googleapis.com/v1beta/models/'
                        .rawurlencode((string) config('services.studio_assistant.gemini_model', 'gemini-2.0-flash'))
                        .':generateContent', [
                            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                            'contents' => [['parts' => [['text' => $question]]]],
                            'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 350],
                        ]);
                $answer = $response->json('candidates.0.content.parts.0.text');
                if ($response->successful() && is_string($answer) && trim($answer) !== '') {
                    return trim($answer);
                }
                Log::notice('Studio assistant AI provider returned an unusable response.', ['provider' => 'gemini', 'status' => $response->status()]);
            } catch (ConnectionException $exception) {
                Log::notice('Studio assistant could not connect to its AI provider.', ['provider' => 'gemini', 'error' => $exception->getMessage()]);
            }
        }

        return null;
    }

    private function answerLocally(string $question, string $locale, array $studio): string
    {
        $question = mb_strtolower(strtr(trim($question), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]));
        $isArabic = $locale === 'ar';
        $pricingIntent = preg_match('/\b(price|prices|cost|how much|rate|pricing)\b/u', $question)
            || preg_match('/(سعر|الأسعار|كم|تكلفة|بكم)/u', $question)
            || preg_match('/[246]\s*(?:-?\s*(?:hours?|hrs?)|ساعات?|ساعة)/u', $question);
        $photographerIntent = preg_match('/\b(photographer|photographers|specialt(?:y|ies)|team)\b/u', $question)
            || preg_match('/(مصور|المصورين|المصورات|التخصص|الفريق)/u', $question);
        $bookingIntent = preg_match('/\b(book|booking|reserve|cart|pay|payment|cancel|release)\b/u', $question)
            || preg_match('/(حجز|احجز|الحجز|السلة|الدفع|ادفع|إلغاء|الغاء|إتاحة|اتاحة)/u', $question);
        $hoursIntent = preg_match('/\b(hours?|open|opening|location|address|support|contact)\b/u', $question)
            || preg_match('/(ساعات|مواعيد|الدوام|الموقع|العنوان|الدعم|التواصل)/u', $question);
        $packageIntent = preg_match('/\b(packages?|offer|offering)\b/u', $question)
            || preg_match('/(الباقات|باقة|الباقة|العروض)/u', $question);

        if ($photographerIntent) {
            if ($studio['photographers'] === []) {
                return $isArabic
                    ? 'لا تتوفر بيانات المصورين حاليًا. يرجى المحاولة لاحقًا أو زيارة صفحة المصورين.'
                    : 'Photographer information is unavailable right now. Please try again later or visit the photographers section.';
            }
            $rows = array_map(fn (array $person): string => $person['name'].' — '
                .($person['specialty'] !== '' ? $person['specialty'] : ($isArabic ? 'لم يُذكر التخصص في الملف العام' : 'no specialty listed in the public profile')),
                $studio['photographers']);

            return ($isArabic ? "مصورو أتيليه فريم:\n" : "Atelier Frame photographers:\n").implode("\n", $rows);
        }

        if ($pricingIntent || $packageIntent) {
            if ($studio['packages'] === []) {
                return $isArabic
                    ? 'تعذر الوصول إلى بيانات الباقات والأسعار المباشرة الآن. يرجى زيارة صفحة الباقات والمحاولة مجددًا.'
                    : 'Live package and pricing information is unavailable right now. Please visit the Packages page and try again.';
            }
            $rows = array_map(function (array $package) use ($isArabic): string {
                $description = $package['description'] !== '' ? ' — '.$package['description'] : '';

                return sprintf(
                    "%s%s\n  2 %s: %s %s · 4 %s: %s %s · 6 %s: %s %s",
                    $package['name'],
                    $description,
                    $isArabic ? 'ساعتان' : 'hours',
                    number_format($package['price'], 2),
                    $isArabic ? 'ر.س' : 'SAR',
                    $isArabic ? 'ساعات' : 'hours',
                    number_format($package['price'] * 1.5, 2),
                    $isArabic ? 'ر.س' : 'SAR',
                    $isArabic ? 'ساعات' : 'hours',
                    number_format($package['price'] * 2, 2),
                    $isArabic ? 'ر.س' : 'SAR',
                );
            }, $studio['packages']);
            $intro = $isArabic
                ? "الباقات والأسعار المباشرة (سعر ساعتين هو الأساسي؛ 4 ساعات × 1.5 و6 ساعات × 2):\n"
                : "Live packages and prices (2 hours is the base price; 4 hours is 1.5x and 6 hours is 2x):\n";

            return $intro.implode("\n", $rows);
        }

        if ($bookingIntent) {
            return $isArabic
                ? 'للحجز: اختاري باقة، ثم مدة الجلسة (ساعتان أو 4 أو 6 ساعات)، وبعدها اختاري موعدًا متاحًا. راجعي التفاصيل في السلة ثم أكملي الدفع بالبطاقة أو إلكترونيًا. لإلغاء الحجز وتحرير الموعد، استخدمي زر «إلغاء وتحرير الموعد» في السلة.'
                : 'To book: choose a package, select a 2-, 4-, or 6-hour duration, then choose an available time. Review the details in your cart and pay by card or online. To cancel and release the time, use “Cancel & release slot” in the cart.';
        }

        if ($hoursIntent) {
            return $isArabic
                ? 'ساعات الاستوديو من 08:00 صباحًا إلى 10:00 مساءً بتوقيت الرياض (Asia/Riyadh). لا يتوفر عنوان أو وسيلة دعم منفصلة على الموقع حاليًا؛ يمكنك متابعة الحجز من صفحة الباقات.'
                : 'Studio hours are 08:00 AM–10:00 PM Asia/Riyadh. The website does not currently list a studio address or separate support contact; you can continue booking from the Packages page.';
        }

        return $isArabic
            ? 'يسعدني مساعدتك في باقات التصوير وأسعار الجلسات والمصورين والحجز والدفع وساعات العمل. ما الذي تودين معرفته؟'
            : 'I can help with photography packages, session prices, photographers, booking, payment, and studio hours. What would you like to know?';
    }
}
