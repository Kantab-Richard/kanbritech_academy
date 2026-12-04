<h2>Understand the topic</h2>
<p>The audio element supplies browser playback controls for a sound resource. Multiple source elements can offer compatible formats. Spoken recordings need a transcript so the information remains available without hearing or playback. Duration, network speed, and encoding affect the experience. Give users control rather than starting sound unexpectedly.</p>
<h2>Worked example</h2>
<pre><code>&lt;audio controls preload=&quot;none&quot;&gt;
  &lt;source src=&quot;welcome.ogg&quot; type=&quot;audio/ogg&quot;&gt;
  &lt;source src=&quot;welcome.mp3&quot; type=&quot;audio/mpeg&quot;&gt;
  &lt;p&gt;&lt;a href=&quot;welcome.mp3&quot;&gt;Download the welcome recording&lt;/a&gt;&lt;/p&gt;
&lt;/audio&gt;
&lt;p&gt;Transcript: Welcome to our beginner HTML workshop.&lt;/p&gt;</code></pre>
<p>The browser chooses a source it can play. Supply real recordings before using the markup; the transcript should reflect the actual spoken content.</p>
<h2>Practice</h2>
<p>Write an audio element for interview.mp3 and include a visible transcript link.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;audio controls src=&quot;interview.mp3&quot; preload=&quot;none&quot;&gt;&lt;/audio&gt;
&lt;a href=&quot;interview-transcript.html&quot;&gt;Interview transcript&lt;/a&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not use an audio file to carry essential information without an equivalent text alternative.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
