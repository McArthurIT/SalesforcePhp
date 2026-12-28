<?php

namespace myoutdeskllc\SalesforcePhp\Requests\Auth;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasFormBody;

class LoginWithClientCredentials extends Request implements HasBody
{
    use HasFormBody;
    protected Method $method = Method::POST;

    public function __construct(
        #[\SensitiveParameter] protected string $consumerKey,
        #[\SensitiveParameter] protected string $consumerSecret
    ) {
    }

    public function defaultBody(): array
    {
        return [
            'grant_type'    => 'client_credentials',
            'client_id'     => $this->consumerKey,
            'client_secret' => $this->consumerSecret,
        ];
    }

    public function resolveEndpoint(): string
    {
        return '/services/oauth2/token';
    }
}
