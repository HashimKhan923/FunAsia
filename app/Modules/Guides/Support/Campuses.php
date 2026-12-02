<?php

namespace App\Modules\Guides\Support;

/**
 * Large campuses with many international students, by country then alphabetically.
 * Coordinates are the main campus (approximate). Add more here; the page lists them all.
 */
final class Campuses
{
    /** @var array<string, array{name: string, city: string, country: string, lat: float, lng: float}> */
    public const ALL = [
        // United States
        'arizona-state' => ['name' => 'Arizona State University', 'city' => 'Tempe, AZ', 'country' => 'US', 'lat' => 33.4242, 'lng' => -111.9281],
        'columbia' => ['name' => 'Columbia University', 'city' => 'New York, NY', 'country' => 'US', 'lat' => 40.8075, 'lng' => -73.9626],
        'george-mason' => ['name' => 'George Mason University', 'city' => 'Fairfax, VA', 'country' => 'US', 'lat' => 38.8315, 'lng' => -77.3080],
        'georgia-tech' => ['name' => 'Georgia Tech', 'city' => 'Atlanta, GA', 'country' => 'US', 'lat' => 33.7756, 'lng' => -84.3963],
        'njit' => ['name' => 'New Jersey Institute of Technology', 'city' => 'Newark, NJ', 'country' => 'US', 'lat' => 40.7424, 'lng' => -74.1784],
        'northeastern' => ['name' => 'Northeastern University', 'city' => 'Boston, MA', 'country' => 'US', 'lat' => 42.3398, 'lng' => -71.0892],
        'nyu' => ['name' => 'New York University', 'city' => 'New York, NY', 'country' => 'US', 'lat' => 40.7295, 'lng' => -73.9965],
        'purdue' => ['name' => 'Purdue University', 'city' => 'West Lafayette, IN', 'country' => 'US', 'lat' => 40.4237, 'lng' => -86.9212],
        'rutgers' => ['name' => 'Rutgers University', 'city' => 'New Brunswick, NJ', 'country' => 'US', 'lat' => 40.5008, 'lng' => -74.4474],
        'san-jose-state' => ['name' => 'San José State University', 'city' => 'San Jose, CA', 'country' => 'US', 'lat' => 37.3352, 'lng' => -121.8811],
        'texas-am' => ['name' => 'Texas A&M University', 'city' => 'College Station, TX', 'country' => 'US', 'lat' => 30.6187, 'lng' => -96.3365],
        'uc-berkeley' => ['name' => 'UC Berkeley', 'city' => 'Berkeley, CA', 'country' => 'US', 'lat' => 37.8719, 'lng' => -122.2585],
        'uic' => ['name' => 'University of Illinois Chicago', 'city' => 'Chicago, IL', 'country' => 'US', 'lat' => 41.8708, 'lng' => -87.6505],
        'uiuc' => ['name' => 'University of Illinois Urbana-Champaign', 'city' => 'Champaign, IL', 'country' => 'US', 'lat' => 40.1020, 'lng' => -88.2272],
        'umich' => ['name' => 'University of Michigan', 'city' => 'Ann Arbor, MI', 'country' => 'US', 'lat' => 42.2780, 'lng' => -83.7382],
        'umd' => ['name' => 'University of Maryland', 'city' => 'College Park, MD', 'country' => 'US', 'lat' => 38.9869, 'lng' => -76.9426],
        'uh' => ['name' => 'University of Houston', 'city' => 'Houston, TX', 'country' => 'US', 'lat' => 29.7199, 'lng' => -95.3422],
        'usc' => ['name' => 'University of Southern California', 'city' => 'Los Angeles, CA', 'country' => 'US', 'lat' => 34.0224, 'lng' => -118.2851],
        'ut-arlington' => ['name' => 'UT Arlington', 'city' => 'Arlington, TX', 'country' => 'US', 'lat' => 32.7299, 'lng' => -97.1140],
        'ut-austin' => ['name' => 'UT Austin', 'city' => 'Austin, TX', 'country' => 'US', 'lat' => 30.2849, 'lng' => -97.7341],
        'ut-dallas' => ['name' => 'UT Dallas', 'city' => 'Richardson, TX', 'country' => 'US', 'lat' => 32.9858, 'lng' => -96.7501],
        // Canada
        'concordia' => ['name' => 'Concordia University', 'city' => 'Montréal, QC', 'country' => 'CA', 'lat' => 45.4972, 'lng' => -73.5790],
        'mcgill' => ['name' => 'McGill University', 'city' => 'Montréal, QC', 'country' => 'CA', 'lat' => 45.5048, 'lng' => -73.5772],
        'sfu' => ['name' => 'Simon Fraser University', 'city' => 'Burnaby, BC', 'country' => 'CA', 'lat' => 49.2781, 'lng' => -122.9199],
        'sheridan' => ['name' => 'Sheridan College (Davis)', 'city' => 'Brampton, ON', 'country' => 'CA', 'lat' => 43.6561, 'lng' => -79.7390],
        'tmu' => ['name' => 'Toronto Metropolitan University', 'city' => 'Toronto, ON', 'country' => 'CA', 'lat' => 43.6577, 'lng' => -79.3788],
        'ualberta' => ['name' => 'University of Alberta', 'city' => 'Edmonton, AB', 'country' => 'CA', 'lat' => 53.5232, 'lng' => -113.5263],
        'ubc' => ['name' => 'University of British Columbia', 'city' => 'Vancouver, BC', 'country' => 'CA', 'lat' => 49.2606, 'lng' => -123.2460],
        'ucalgary' => ['name' => 'University of Calgary', 'city' => 'Calgary, AB', 'country' => 'CA', 'lat' => 51.0784, 'lng' => -114.1288],
        'uoft' => ['name' => 'University of Toronto', 'city' => 'Toronto, ON', 'country' => 'CA', 'lat' => 43.6629, 'lng' => -79.3957],
        'uwaterloo' => ['name' => 'University of Waterloo', 'city' => 'Waterloo, ON', 'country' => 'CA', 'lat' => 43.4723, 'lng' => -80.5449],
        'yorku' => ['name' => 'York University', 'city' => 'Toronto, ON', 'country' => 'CA', 'lat' => 43.7735, 'lng' => -79.5019],
    ];
}
