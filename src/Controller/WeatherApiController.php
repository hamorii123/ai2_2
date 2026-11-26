<?php

namespace App\Controller;

use App\Entity\Measurement;
use App\Service\WeatherUtil;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class WeatherApiController extends AbstractController
{
    #[Route('/api/v1/weather', name: 'app_weather_api', methods: ['GET'])]
    public function index(
        #[MapQueryParameter] string $country,
        #[MapQueryParameter] string $city,
        WeatherUtil $weatherUtil,
        Request $request,
        #[MapQueryParameter('twig')] bool $twig = false
    ): Response {
        $format = $request->query->get('format', 'json');

        $measurements = $weatherUtil->getWeatherForCountryAndCity($country, $city);

        if (!in_array($format, ['json', 'csv'], true)) {
            return $this->json([
                'error' => 'Unsupported format. Use json or csv.',
            ], 400);
        }

        if ($twig) {
            $template = $format === 'csv'
                ? 'weather_api/index.csv.twig'
                : 'weather_api/index.json.twig';

            $response = $this->render($template, [
                'city' => $city,
                'country' => $country,
                'measurements' => $measurements,
            ]);

            $response->headers->set(
                'Content-Type',
                $format === 'csv'
                    ? 'text/csv; charset=UTF-8'
                    : 'application/json; charset=UTF-8'
            );

            return $response;
        }

        if ($format === 'csv') {
            $csv = "city,country,date,celsius,fahrenheit\r\n";

            foreach ($measurements as $measurement) {
                $csv .= sprintf(
                    "%s,%s,%s,%s\r\n",
                    $city,
                    $country,
                    $measurement->getDate()->format('Y-m-d'),
                    $measurement->getCelsius(),
                    $measurement->getFahrenheit()
                );
            }

            return new Response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'inline; filename="weather.csv"',
            ]);
        }

        return $this->json([
            'city' => $city,
            'country' => $country,
            'measurements' => array_map(
                fn(Measurement $m) => [
                    'date' => $m->getDate()->format('Y-m-d'),
                    'celsius' => $m->getCelsius(),
                    'fahrenheit' => $m->getFahrenheit(),
                ],
                $measurements
            ),
        ]);
    }
}
