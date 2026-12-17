<?php

namespace Spatie\Ssr\Tests\Engines;

use PHPUnit\Framework\TestCase;
use Spatie\Ssr\Engines\Node;
use Spatie\Ssr\Exceptions\EngineError;

class NodeTest extends TestCase
{
    private $nodePath;

    private $tempPath;

    public function setup(): void
    {
        $this->nodePath = getenv('NODE_PATH') ?: '/usr/local/bin/node';
        $this->tempPath = __DIR__.'/../temp';
    }

    /** @test */
    public function it_can_run_a_script_and_return_its_contents()
    {
        $engine = new Node($this->nodePath, $this->tempPath);

        $result = $engine->run("console.log('Hello, world!')");

        $this->assertEquals('Hello, world!', $result);
    }

    /**
     * @test
     * @dataProvider tempDirectoryNames
     */
    public function it_can_run_a_script_from_a_temp_path_with_shell_characters(string $directoryName)
    {
        $tempPath = sys_get_temp_dir().'/'.$directoryName.' '.uniqid();

        mkdir($tempPath);

        $locale = setlocale(LC_CTYPE, 0);
        setlocale(LC_CTYPE, 'C');

        try {
            $engine = new Node($this->nodePath, $tempPath);

            $this->assertEquals('Hello, world!', $engine->run("console.log('Hello, world!')"));
        } finally {
            setlocale(LC_CTYPE, $locale);
            rmdir($tempPath);
        }
    }

    public function tempDirectoryNames(): array
    {
        return [
            'spaces' => ['ssr temp'],
            'single quote' => ["ssr'temp"],
            'shell expansion' => ['ssr $HOME `whoami` $(whoami)'],
            'shell operators' => ['ssr; echo unexpected & (temp)'],
            'non-ASCII characters' => ['ssr-é'],
        ];
    }

    /** @test */
    public function it_preserves_node_command_line_arguments()
    {
        $engine = new Node($this->nodePath.' --no-warnings', $this->tempPath);

        $this->assertEquals('["--no-warnings"]', $engine->run('console.log(JSON.stringify(process.execArgv))'));
    }

    /** @test */
    public function it_throws_an_engine_error_when_a_script_is_invalid()
    {
        $engine = new Node($this->nodePath, $this->tempPath);

        $this->expectException(EngineError::class);

        $engine->run('foo.bar.baz()');
    }

    /** @test */
    public function it_has_a_dispatch_handler()
    {
        $engine = new Node($this->nodePath, $this->tempPath);

        $this->assertEquals('console.log', $engine->getDispatchHandler());
    }
}
